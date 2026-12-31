<?php

declare(strict_types=1);

namespace App\Modules\Ordenes\Application\Queries;

use App\Modules\Casos\Contracts\CasoLookup;
use App\Modules\Ordenes\Domain\Enums\AreaDesarme;
use App\Modules\Ordenes\Domain\Enums\EstadoOrden;
use App\Modules\Ordenes\Domain\Enums\EstadoPedidoMovimiento;
use App\Modules\Ordenes\Domain\Enums\PrioridadOrden;
use App\Modules\Ordenes\Domain\Models\OrdenDesarme;
use App\Modules\Ordenes\Domain\Models\PedidoMovimiento;
use App\Modules\Predio\Contracts\UbicacionDeVehiculos;
use App\Modules\Predio\Contracts\Ubicaciones;
use App\Modules\Predio\Contracts\UbicacionResumen;
use App\Shared\Etiquetas\EtiquetasEstado;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;

/**
 * Lo que ve quien mueve los vehículos (§6.5, §6.1): qué vehículo, dónde está, adónde hay que llevarlo, cuántas órdenes
 * lo esperan, en qué estado está el pedido y quién se hizo cargo. Carga en lote.
 */
final readonly class PresentadorDeMovimientos
{
    public function __construct(
        private CasoLookup $casos,
        private UbicacionDeVehiculos $dondeEstan,
        private Ubicaciones $ubicaciones,
        private DatosDePresentacion $datos,
        private EtiquetasEstado $etiquetas,
    ) {}

    /**
     * @param  EloquentCollection<int, PedidoMovimiento>  $pedidos
     * @return list<array<string, mixed>>
     */
    public function pedidos(EloquentCollection $pedidos, ?int $paraUserId = null): array
    {
        if ($pedidos->isEmpty()) {
            return [];
        }

        $casoIds = DatosDePresentacion::ids($pedidos->pluck('caso_id'));
        $casos = $this->casos->porIds($casoIds);
        $donde = $this->dondeEstan->actuales($casoIds);
        $personas = $this->datos->personas($pedidos->pluck('responsable_id'));
        $esperan = $this->ordenesQueEsperan($casoIds);
        $destinos = [];

        return array_values($pedidos->map(function (PedidoMovimiento $pedido) use ($casos, $donde, $personas, $esperan, $paraUserId, &$destinos): array {
            $ordenes = $esperan["{$pedido->caso_id}:{$pedido->area->value}"] ?? ['cantidad' => 0, 'urgentes' => 0];

            return [
                'uuid' => $pedido->uuid,
                'estado' => $pedido->estado->value,
                'estado_etiqueta' => $this->etiquetas->de($pedido->estado)['etiqueta'],
                'abierto' => $pedido->estado->abierto(),
                'vehiculo' => $this->datos->vehiculo($casos[$pedido->caso_id] ?? null, $donde[$pedido->caso_id]->etiqueta ?? null),
                'origen' => $this->datos->ubicacionNombre($pedido->origen_ubicacion_id),
                'destino' => [
                    'area' => $pedido->area->value,
                    'area_etiqueta' => $pedido->area->etiqueta(),
                    // Dónde se hace hoy ese desarme (las funciones de cada ubicación las edita el cliente).
                    'ubicaciones' => $destinos[$pedido->area->value] ??= $this->dondeSeDesarma($pedido->area),
                    'llego_a' => $this->datos->ubicacionNombre($pedido->destino_ubicacion_id),
                ],
                'ordenes_esperando' => $ordenes['cantidad'],
                'cliente_esperando' => $ordenes['urgentes'] > 0,
                'responsable' => $pedido->responsable_id === null ? null : ($personas[$pedido->responsable_id] ?? null),
                'pedido_at' => $pedido->created_at->toIso8601String(),
                'tomado_at' => $pedido->tomado_at?->toIso8601String(),
                'cerrado_at' => $pedido->cerrado_at?->toIso8601String(),
                'es_mio' => $paraUserId !== null && $pedido->responsable_id === $paraUserId,
                'se_puede_tomar' => $pedido->estado === EstadoPedidoMovimiento::Pendiente,
            ];
        })->all());
    }

    /**
     * @param  list<int>  $casoIds
     * @return array<string, array{cantidad: int, urgentes: int}> por «caso:área»
     */
    private function ordenesQueEsperan(array $casoIds): array
    {
        $porClave = [];
        $ordenes = OrdenDesarme::query()->whereIn('caso_id', $casoIds)->where('estado', EstadoOrden::EsperandoAuto->value)->get(['caso_id', 'area', 'prioridad']);

        foreach ($ordenes as $orden) {
            $clave = "{$orden->caso_id}:{$orden->area->value}";
            $porClave[$clave] ??= ['cantidad' => 0, 'urgentes' => 0];
            $porClave[$clave]['cantidad']++;
            $porClave[$clave]['urgentes'] += $orden->prioridad === PrioridadOrden::ClienteEsperando ? 1 : 0;
        }

        return $porClave;
    }

    /** @return list<array{uuid: string, nombre: string}> */
    private function dondeSeDesarma(AreaDesarme $area): array
    {
        return array_map(fn (UbicacionResumen $u): array => ['uuid' => $u->uuid, 'nombre' => $u->nombre], $this->ubicaciones->conFuncion($area->funcion()));
    }
}
