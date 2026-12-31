<?php

declare(strict_types=1);

namespace App\Modules\Ordenes\Application\Services;

use App\Models\User;
use App\Modules\Casos\Contracts\CasoBloqueos;
use App\Modules\Ordenes\Contracts\OrdenesPermiso;
use App\Modules\Ordenes\Domain\Enums\EstadoConsulta;
use App\Modules\Ordenes\Domain\Models\ConsultaBuscador;
use App\Modules\Predio\Contracts\FuncionUbicacion;
use App\Modules\Predio\Contracts\Ubicaciones;
use App\Modules\Stock\Contracts\PiezaParaDesarmar;
use App\Modules\Stock\Contracts\PiezasParaDesarmar;
use App\Shared\Auth\Actor;
use App\Shared\Exceptions\ReglaDeNegocioException;

/**
 * Lo que tiene que cumplirse para pedir un desarme (§6.5, §6.1, §6.11): la pieza sigue puesta en el vehículo y no tiene
 * un ajuste de stock esperando a un superior (§6.4), el vehículo se puede desarmar, la persona puntual toma órdenes, la
 * sucursal de retiro vende y la consulta es del vendedor.
 */
final readonly class ReglasDelPedido
{
    public const string YA_PEDIDA = 'Esa pieza ya tiene una orden de desarme abierta.';

    public const string AJUSTE_PENDIENTE = 'Esta pieza tiene un ajuste de stock esperando la aprobación de un superior: no se puede volver a pedir hasta que se resuelva.';

    public const string PARA_COMPACTAR = 'Ese vehículo ya está marcado listo para compactar: salió de la lista de los que se desarman.';

    public function __construct(
        private PiezasParaDesarmar $piezas,
        private CasoBloqueos $bloqueos,
        private Ubicaciones $ubicaciones,
    ) {}

    public function piezaQueSePuedePedir(string $uuid): PiezaParaDesarmar
    {
        $pieza = $this->piezas->porUuid($uuid);

        return match (true) {
            $pieza === null, $pieza->casoId === null => throw new ReglaDeNegocioException('pieza_inexistente', 'Esa pieza no está en el stock. Volvé a buscarla.'),
            ! $pieza->estaPuesta(), $pieza->estaDescartada() => throw new ReglaDeNegocioException('pieza_no_esta_en_el_vehiculo', 'Esa pieza ya no está puesta en el vehículo: no hay nada que desarmar.'),
            $pieza->esperaAjusteDeStock() => throw new ReglaDeNegocioException('pieza_con_ajuste_pendiente', self::AJUSTE_PENDIENTE),
            $pieza->vaACompactarse() => throw new ReglaDeNegocioException('vehiculo_para_compactar', self::PARA_COMPACTAR),
            default => $pieza,
        };
    }

    /** Por qué esa pieza puesta no se puede pedir ahora, para mostrarlo en el formulario; null si se puede. */
    public function motivoParaNoPedir(PiezaParaDesarmar $pieza, bool $yaPedida): ?string
    {
        return match (true) {
            $yaPedida => self::YA_PEDIDA,
            $pieza->esperaAjusteDeStock() => self::AJUSTE_PENDIENTE,
            $pieza->vaACompactarse() => self::PARA_COMPACTAR,
            default => null,
        };
    }

    /** Caso Complicado, anulado o 08: no se desarma (§6.1, §6.11). */
    public function vehiculoQueSeDesarma(int $casoId): void
    {
        $bloqueo = $this->bloqueo($casoId);
        if ($bloqueo !== null) {
            throw new ReglaDeNegocioException($bloqueo[0], $bloqueo[1]);
        }
    }

    /** @return array{0: string, 1: string}|null la regla y el texto para la pantalla; null si se puede desarmar */
    public function bloqueo(int $casoId): ?array
    {
        return match (true) {
            $this->bloqueos->estaAnulado($casoId) => ['caso_anulado', 'El caso de ese vehículo está anulado: no se desarma.'],
            $this->bloqueos->estaComplicado($casoId) => ['caso_complicado', 'El vehículo es un Caso Complicado: está bloqueado para desarmar hasta que se levante la marca.'],
            ! $this->bloqueos->seDesarma($casoId) => ['no_se_desarma', 'Ese vehículo no se desarma (es un 08 que no volvió al circuito de baja).'],
            default => null,
        };
    }

    /** Los repuestos que solo algunos saben sacar (§6.5): a una persona que desarma. */
    public function dirigidaA(?string $uuid): ?int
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

    /** Donde el cliente la retira (§6.5): una sucursal que vende. Sin elegir, la del vendedor si vende. */
    public function sucursalDeRetiro(?string $uuid, Actor $actor): ?int
    {
        $id = $uuid === null ? $actor->sucursalId : $this->ubicaciones->porUuid($uuid)?->id;
        $vende = $id !== null && in_array(FuncionUbicacion::Vende, $this->ubicaciones->funciones($id), true);

        return match (true) {
            $vende => $id,
            $uuid === null => null,
            default => throw new ReglaDeNegocioException('no_es_sucursal', 'Elegí una sucursal donde se venda.'),
        };
    }

    /** La consulta que este pedido cierra: del mismo vendedor, del mismo vehículo y todavía abierta. */
    public function consultaQueTermina(?string $uuid, Actor $actor, int $casoId): ?int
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
}
