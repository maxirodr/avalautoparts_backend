<?php

declare(strict_types=1);

namespace App\Modules\Ordenes\Application\Actions;

use App\Modules\Identidad\Contracts\Autorizaciones;
use App\Modules\Identidad\Contracts\SolicitudDeAutorizacion;
use App\Modules\Identidad\Contracts\SujetoDeAutorizacion;
use App\Modules\Ordenes\Application\Data\NuevoPedido;
use App\Modules\Ordenes\Application\Services\AvisoDeStock;
use App\Modules\Ordenes\Application\Services\Encaminamiento;
use App\Modules\Ordenes\Application\Services\HistoriaDeLaOrden;
use App\Modules\Ordenes\Application\Services\Prioridad;
use App\Modules\Ordenes\Application\Services\ReglasDelPedido;
use App\Modules\Ordenes\Domain\Enums\EstadoConsulta;
use App\Modules\Ordenes\Domain\Enums\EstadoOrden;
use App\Modules\Ordenes\Domain\Enums\PrioridadOrden;
use App\Modules\Ordenes\Domain\Models\ConsultaBuscador;
use App\Modules\Ordenes\Domain\Models\OrdenDesarme;
use App\Modules\Ordenes\Events\OrdenDesarmePedida;
use App\Modules\Stock\Contracts\PiezaParaDesarmar;
use App\Shared\Auth\Actor;
use App\Shared\Exceptions\ReglaDeNegocioException;
use Carbon\CarbonImmutable;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;

/**
 * El pedido de desarme (§6.5, C.5): del mostrador al predio, sin aprobaciones en el medio salvo que la pieza tenga el
 * trámite sin finalizar (§6.3). El vendedor no elige a quién: el sistema la encamina por dónde está el vehículo (del partido, la parte
 * donde está la pieza) y qué pieza es. Reenviar el mismo pedido (mismo uuid) devuelve la orden que ya estaba; una pieza tiene una sola orden abierta.
 */
final readonly class PedirDesarmeAction
{
    public const string SUJETO = 'orden_desarme';

    /** Desarmar una pieza con el trámite sin finalizar pasa por la aprobación del supervisor (§6.3). */
    public const string TIPO_TRAMITE = 'desarme_tramite_sin_finalizar';

    public const string YA_HAY_EN_DEPOSITO = 'Ya hay una pieza igual o equivalente en el depósito. Si la querés mandar a desarmar igual, confirmalo con «Seguir igual».';

    public function __construct(
        private ReglasDelPedido $reglas,
        private Encaminamiento $encaminamiento,
        private Prioridad $prioridad,
        private HistoriaDeLaOrden $historia,
        private Autorizaciones $autorizaciones,
        private AvisoDeStock $avisoDeStock,
    ) {}

    public function execute(NuevoPedido $pedido, Actor $actor): OrdenDesarme
    {
        $existente = OrdenDesarme::query()->where('uuid', $pedido->uuid)->first();
        if ($existente !== null) {
            return $existente->vendedor_id === $actor->userId()
                ? $existente
                : throw new ReglaDeNegocioException('pedido_repetido', 'Ese pedido ya se cargó. Volvé a abrir la pantalla.');
        }

        $pieza = $this->reglas->piezaQueSePuedePedir($pedido->piezaUuid);
        $casoId = (int) $pieza->casoId;
        $this->reglas->vehiculoQueSeDesarma($casoId);
        $ubicacionId = (int) $this->encaminamiento->dondeEstaLaPieza($pieza)->ubicacionId;
        $area = $this->encaminamiento->area($pieza->piezaCatalogoId);
        $tramitePendiente = $pieza->conDocumentacion && ! $pieza->habilitada;
        $yaEnDeposito = $this->avisoDeStock->cuantas($pieza->id);
        if ($yaEnDeposito > 0 && ! $pedido->seguirIgual) {
            // No bloquea (§6.5): el vendedor lo confirma con «Seguir igual» y el pedido entra, con la decisión registrada.
            throw new ReglaDeNegocioException('stock_existente', self::YA_HAY_EN_DEPOSITO);
        }
        $estado = match (true) {
            $tramitePendiente => EstadoOrden::EsperandoAutorizacion,
            $this->encaminamiento->seDesarmaAhi($ubicacionId, $area) => EstadoOrden::Pedida,
            default => EstadoOrden::EsperandoAuto,
        };
        $datos = [
            'uuid' => $pedido->uuid,
            'pieza_id' => $pieza->id,
            'caso_id' => $casoId,
            'estructura_id' => $pieza->estructuraId,
            'pieza_catalogo_id' => $pieza->piezaCatalogoId,
            'vendedor_id' => $actor->userId(),
            'area' => $area,
            'ubicacion_id' => $ubicacionId,
            'sucursal_retiro_id' => $this->reglas->sucursalDeRetiro($pedido->sucursalRetiroUuid, $actor),
            'cliente_nombre' => self::texto($pedido->clienteNombre),
            'dirigida_a' => $this->reglas->dirigidaA($pedido->dirigidaAUuid),
            'nota' => self::texto($pedido->nota),
            'aviso_stock_omitido' => $yaEnDeposito > 0,
            'created_by' => $actor->userId(),
        ];

        try {
            return DB::transaction(function () use ($pedido, $actor, $pieza, $estado, $datos, $yaEnDeposito): OrdenDesarme {
                $urgente = $pedido->clienteEsperando && $this->prioridad->hayLugar($actor->userId());
                $consultaId = $this->reglas->consultaQueTermina($pedido->consultaUuid, $actor, $datos['caso_id']);

                $orden = new OrdenDesarme;
                $this->historia->pasar($orden, $estado, $actor->userId(), [
                    ...$datos,
                    'consulta_id' => $consultaId,
                    'prioridad' => $urgente ? PrioridadOrden::ClienteEsperando : PrioridadOrden::Normal,
                    'pedida_at' => CarbonImmutable::now(),
                ]);

                if ($consultaId !== null) {
                    ConsultaBuscador::query()->whereKey($consultaId)->update([
                        'estado' => EstadoConsulta::Cerrada, 'cerrada_at' => CarbonImmutable::now(), 'orden_id' => $orden->id,
                    ]);
                }
                if ($yaEnDeposito > 0) {
                    $this->avisoDeStock->registrarQueSiguioIgual($orden, $yaEnDeposito, $actor);
                }
                if ($pedido->clienteEsperando && ! $urgente) {
                    $this->prioridad->pedirPasarElLimite($orden, $actor, $pedido->motivoExcepcion);
                }
                if ($estado === EstadoOrden::EsperandoAutorizacion) {
                    $this->pedirDesarmarSinFinalizar($orden, $pieza, $actor, $pedido->motivoExcepcion);
                }

                event(new OrdenDesarmePedida($orden->id, $orden->uuid, $orden->caso_id, $pieza->id, $orden->ubicacion_id, $actor->userId()));

                return $orden->refresh();
            });
        } catch (UniqueConstraintViolationException) {
            // Doble clic o dos vendedores a la vez: la base deja una sola orden abierta por pieza (uk_ordenes_abierta).
            return OrdenDesarme::query()->where('uuid', $pedido->uuid)->where('vendedor_id', $actor->userId())->first()
                ?? throw new ReglaDeNegocioException('orden_ya_pedida', ReglasDelPedido::YA_PEDIDA);
        }
    }

    private function pedirDesarmarSinFinalizar(OrdenDesarme $orden, PiezaParaDesarmar $pieza, Actor $actor, ?string $motivo): void
    {
        $this->autorizaciones->solicitar(new SolicitudDeAutorizacion(
            tipo: self::TIPO_TRAMITE,
            sujeto: new SujetoDeAutorizacion(self::SUJETO, $orden->id, $orden->uuid),
            resumen: "Desarmar una pieza del RP {$pieza->rp} con el trámite sin finalizar",
            motivo: self::texto($motivo) ?? 'La pieza todavía no está habilitada por el trámite',
            actor: $actor,
            datos: ['orden_uuid' => $orden->uuid, 'rp' => $pieza->rp],
        ));
    }

    private static function texto(?string $texto): ?string
    {
        $limpio = $texto === null ? '' : trim($texto);

        return $limpio === '' ? null : $limpio;
    }
}
