<?php

declare(strict_types=1);

namespace App\Modules\Ordenes\Infrastructure\Listeners;

use App\Modules\Avisos\Contracts\Avisador;
use App\Modules\Avisos\Contracts\AvisoParaPersonas;
use App\Modules\Avisos\Contracts\SujetoDelAviso;
use App\Modules\Casos\Contracts\CasoLookup;
use App\Modules\Identidad\Contracts\DirectorioDePersonas;
use App\Modules\Ordenes\Contracts\OrdenesPermiso;
use App\Modules\Ordenes\Domain\Enums\EstadoOrden;
use App\Modules\Ordenes\Domain\Models\OrdenDesarme;
use App\Modules\Ordenes\Domain\Models\PedidoMovimiento;
use App\Modules\Ordenes\Events\PedidoMovimientoGenerado;
use App\Modules\Predio\Contracts\Ubicaciones;
use Illuminate\Contracts\Events\ShouldHandleEventsAfterCommit;

/**
 * El pedido le llega a quienes mueven los vehículos (C.0 «Avisos del sistema», H-LOG-12): una sola vez por pedido,
 * aunque después lo esperen más órdenes.
 */
final readonly class AvisarPedidoDeMovimiento implements ShouldHandleEventsAfterCommit
{
    public const string TIPO = 'pedido_movimiento';

    public function __construct(
        private Avisador $avisador,
        private DirectorioDePersonas $directorio,
        private CasoLookup $casos,
        private Ubicaciones $ubicaciones,
    ) {}

    public function handle(PedidoMovimientoGenerado $evento): void
    {
        $pedido = PedidoMovimiento::query()->find($evento->pedidoId);
        $quienes = $this->directorio->conPermiso(OrdenesPermiso::MoverVehiculo->value);
        if ($pedido === null || $quienes === []) {
            return;
        }

        $caso = $this->casos->porId($pedido->caso_id);
        $vehiculo = $caso === null ? 'un vehículo' : trim("el RP {$caso->rp} ".trim("{$caso->marca} {$caso->modelo}"));
        $origen = $this->ubicaciones->porId($pedido->origen_ubicacion_id)?->nombre;
        $esperaUnaOrden = OrdenDesarme::query()->where('caso_id', $pedido->caso_id)->where('area', $pedido->area->value)
            ->where('estado', EstadoOrden::EsperandoAuto->value)->exists();

        $this->avisador->avisar(new AvisoParaPersonas(
            tipo: self::TIPO,
            titulo: 'Hay que mover un vehículo para desarmarlo',
            cuerpo: ($esperaUnaOrden ? "Una orden de desarme espera {$vehiculo}" : 'Logística mandó a desarmar '.$vehiculo)
                .($origen === null ? '' : ", que está en {$origen}").': hay que llevarlo al '.mb_strtolower($pedido->area->etiqueta()).'.',
            userIds: $quienes,
            idempotencyKey: self::TIPO.":{$pedido->uuid}",
            sujeto: new SujetoDelAviso(self::TIPO, $pedido->uuid),
        ));
    }
}
