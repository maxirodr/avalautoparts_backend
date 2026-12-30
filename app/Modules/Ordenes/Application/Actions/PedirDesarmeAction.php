<?php

declare(strict_types=1);

namespace App\Modules\Ordenes\Application\Actions;

use App\Models\User;
use App\Modules\Casos\Contracts\CasoBloqueos;
use App\Modules\Identidad\Contracts\Autorizaciones;
use App\Modules\Identidad\Contracts\SolicitudDeAutorizacion;
use App\Modules\Identidad\Contracts\SujetoDeAutorizacion;
use App\Modules\Ordenes\Application\Data\NuevoPedido;
use App\Modules\Ordenes\Application\Services\Encaminamiento;
use App\Modules\Ordenes\Application\Services\HistoriaDeLaOrden;
use App\Modules\Ordenes\Application\Services\Prioridad;
use App\Modules\Ordenes\Contracts\OrdenesPermiso;
use App\Modules\Ordenes\Contracts\PiezaParaDesarmar;
use App\Modules\Ordenes\Contracts\PiezasParaDesarmar;
use App\Modules\Ordenes\Domain\Enums\EstadoConsulta;
use App\Modules\Ordenes\Domain\Enums\EstadoOrden;
use App\Modules\Ordenes\Domain\Enums\PrioridadOrden;
use App\Modules\Ordenes\Domain\Models\ConsultaBuscador;
use App\Modules\Ordenes\Domain\Models\OrdenDesarme;
use App\Modules\Ordenes\Events\OrdenDesarmePedida;
use App\Modules\Predio\Contracts\FuncionUbicacion;
use App\Modules\Predio\Contracts\Ubicaciones;
use App\Shared\Auth\Actor;
use App\Shared\Exceptions\ReglaDeNegocioException;
use Carbon\CarbonImmutable;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

/**
 * El pedido de desarme (§6.5, C.5): del mostrador al predio, sin aprobaciones en el medio salvo que la pieza tenga el
 * trámite sin finalizar (§6.3). El vendedor no elige a quién: el sistema la encamina por dónde está el vehículo y qué
 * pieza es. Reenviar el mismo pedido (mismo uuid) devuelve la orden que ya estaba.
 */
final readonly class PedirDesarmeAction
{
    public const string SUJETO = 'orden_desarme';

    /** Desarmar una pieza con el trámite sin finalizar pasa por la aprobación del supervisor (§6.3). */
    public const string TIPO_TRAMITE = 'desarme_tramite_sin_finalizar';

    public function __construct(
        private PiezasParaDesarmar $piezas,
        private CasoBloqueos $bloqueos,
        private Encaminamiento $encaminamiento,
        private Ubicaciones $ubicaciones,
        private Prioridad $prioridad,
        private HistoriaDeLaOrden $historia,
        private Autorizaciones $autorizaciones,
    ) {}

    public function execute(NuevoPedido $pedido, Actor $actor): OrdenDesarme
    {
        $existente = OrdenDesarme::query()->where('uuid', $pedido->uuid)->first();
        if ($existente !== null) {
            return $existente->vendedor_id === $actor->userId()
                ? $existente
                : throw new ReglaDeNegocioException('pedido_repetido', 'Ese pedido ya se cargó. Volvé a abrir la pantalla.');
        }

        $pieza = $this->piezaQueSePuedePedir($pedido->piezaUuid);
        $casoId = (int) $pieza->casoId;
        $this->vehiculoQueSeDesarma($casoId);
        $donde = $this->encaminamiento->dondeEsta($casoId);
        $ubicacionId = (int) $donde->ubicacionId;
        $area = $this->encaminamiento->area($pieza->piezaCatalogoId);
        $dirigidaA = $this->dirigidaA($pedido->dirigidaAUuid);
        $retiro = $this->sucursalDeRetiro($pedido->sucursalRetiroUuid, $actor);
        $tramitePendiente = $pieza->conDocumentacion && ! $pieza->habilitada;

        try {
            return DB::transaction(function () use ($pedido, $actor, $pieza, $casoId, $ubicacionId, $area, $dirigidaA, $retiro, $tramitePendiente): OrdenDesarme {
                $urgente = $pedido->clienteEsperando && $this->prioridad->hayLugar($actor->userId());
                $estado = match (true) {
                    $tramitePendiente => EstadoOrden::EsperandoAutorizacion,
                    $this->encaminamiento->seDesarmaAhi($ubicacionId, $area) => EstadoOrden::Pedida,
                    default => EstadoOrden::EsperandoAuto,
                };

                $orden = new OrdenDesarme;
                $this->historia->pasar($orden, $estado, $actor->userId(), [
                    'uuid' => $pedido->uuid,
                    'pieza_id' => $pieza->id,
                    'caso_id' => $casoId,
                    'pieza_catalogo_id' => $pieza->piezaCatalogoId,
                    'vendedor_id' => $actor->userId(),
                    'consulta_id' => $this->consultaQueTermina($pedido->consultaUuid, $actor, $casoId),
                    'area' => $area,
                    'ubicacion_id' => $ubicacionId,
                    'sucursal_retiro_id' => $retiro,
                    'cliente_nombre' => $this->texto($pedido->clienteNombre),
                    'dirigida_a' => $dirigidaA,
                    'prioridad' => $urgente ? PrioridadOrden::ClienteEsperando : PrioridadOrden::Normal,
                    'nota' => $this->texto($pedido->nota),
                    'pedida_at' => CarbonImmutable::now(),
                    'created_by' => $actor->userId(),
                ]);

                ConsultaBuscador::query()->whereKey($orden->consulta_id)->update([
                    'estado' => EstadoConsulta::Cerrada, 'cerrada_at' => CarbonImmutable::now(), 'orden_id' => $orden->id,
                ]);

                if ($pedido->clienteEsperando && ! $urgente) {
                    $this->prioridad->pedirPasarElLimite($orden, $actor, $pedido->motivoExcepcion);
                }
                if ($tramitePendiente) {
                    $this->pedirDesarmarSinFinalizar($orden, $pieza, $actor, $pedido->motivoExcepcion);
                }

                event(new OrdenDesarmePedida($orden->id, $orden->uuid, $casoId, $pieza->id, $ubicacionId, $actor->userId()));

                return $orden->refresh();
            });
        } catch (QueryException $e) {
            if (str_contains($e->getMessage(), 'uk_ordenes_abierta')) {
                throw new ReglaDeNegocioException('orden_ya_pedida', 'Esa pieza ya tiene una orden de desarme abierta.');
            }
            throw $e;
        }
    }

    private function piezaQueSePuedePedir(string $uuid): PiezaParaDesarmar
    {
        $pieza = $this->piezas->porUuid($uuid);

        return match (true) {
            $pieza === null, $pieza->casoId === null => throw new ReglaDeNegocioException('pieza_inexistente', 'Esa pieza no está en el stock. Volvé a buscarla.'),
            ! $pieza->estaPuesta(), $pieza->estaDescartada() => throw new ReglaDeNegocioException('pieza_no_esta_en_el_vehiculo', 'Esa pieza ya no está puesta en el vehículo: no hay nada que desarmar.'),
            default => $pieza,
        };
    }

    /** Caso Complicado, anulado o 08: no se desarma (§6.1, §6.11). */
    private function vehiculoQueSeDesarma(int $casoId): void
    {
        match (true) {
            $this->bloqueos->estaAnulado($casoId) => throw new ReglaDeNegocioException('caso_anulado', 'El caso de ese vehículo está anulado: no se desarma.'),
            $this->bloqueos->estaComplicado($casoId) => throw new ReglaDeNegocioException('caso_complicado', 'El vehículo es un Caso Complicado: está bloqueado para desarmar hasta que se levante la marca.'),
            ! $this->bloqueos->seDesarma($casoId) => throw new ReglaDeNegocioException('no_se_desarma', 'Ese vehículo no se desarma (es un 08 que no volvió al circuito de baja).'),
            default => null,
        };
    }

    /** Los repuestos que solo algunos saben sacar (§6.5): a una persona que desarma. */
    private function dirigidaA(?string $uuid): ?int
    {
        if ($uuid === null) {
            return null;
        }

        $persona = User::query()->where('uuid', $uuid)->where('activo', true)->first();
        if ($persona === null || ! $persona->can(OrdenesPermiso::Trabajar->value)) {
            throw new ReglaDeNegocioException('persona_no_desarma', 'Esa persona no toma órdenes de desarme. Elegí otra o dejala para el equipo.');
        }

        return (int) $persona->getKey();
    }

    private function sucursalDeRetiro(?string $uuid, Actor $actor): ?int
    {
        $id = $uuid === null ? $actor->sucursalId : $this->ubicaciones->porUuid($uuid)?->id;
        if ($id === null) {
            return $uuid === null ? null : throw new ReglaDeNegocioException('no_es_sucursal', 'Elegí una sucursal donde se venda.');
        }

        $vende = in_array(FuncionUbicacion::Vende, $this->ubicaciones->funciones($id), true);

        return match (true) {
            $vende => $id,
            $uuid === null => null,
            default => throw new ReglaDeNegocioException('no_es_sucursal', 'Elegí una sucursal donde se venda.'),
        };
    }

    private function consultaQueTermina(?string $uuid, Actor $actor, int $casoId): ?int
    {
        if ($uuid === null) {
            return null;
        }

        $consulta = ConsultaBuscador::query()->where('uuid', $uuid)->where('vendedor_id', $actor->userId())->lockForUpdate()->first();

        return match (true) {
            $consulta === null, $consulta->caso_id !== $casoId => throw new ReglaDeNegocioException('consulta_de_otro_vehiculo', 'Esa consulta no es tuya o es de otro vehículo.'),
            $consulta->estado === EstadoConsulta::Cerrada => throw new ReglaDeNegocioException('consulta_cerrada', 'Esa consulta ya está cerrada.'),
            default => $consulta->id,
        };
    }

    private function pedirDesarmarSinFinalizar(OrdenDesarme $orden, PiezaParaDesarmar $pieza, Actor $actor, ?string $motivo): void
    {
        $this->autorizaciones->solicitar(new SolicitudDeAutorizacion(
            tipo: self::TIPO_TRAMITE,
            sujeto: new SujetoDeAutorizacion(self::SUJETO, $orden->id, $orden->uuid),
            resumen: "Desarmar una pieza del RP {$pieza->rp} con el trámite sin finalizar",
            motivo: $this->texto($motivo) ?? 'La pieza todavía no está habilitada por el trámite',
            actor: $actor,
            datos: ['orden_uuid' => $orden->uuid, 'rp' => $pieza->rp],
        ));
    }

    private function texto(?string $texto): ?string
    {
        $limpio = $texto === null ? '' : trim($texto);

        return $limpio === '' ? null : $limpio;
    }
}
