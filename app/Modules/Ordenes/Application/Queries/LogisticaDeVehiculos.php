<?php

declare(strict_types=1);

namespace App\Modules\Ordenes\Application\Queries;

use App\Modules\Casos\Contracts\CasoResumen;
use App\Modules\Ordenes\Application\Services\Encaminamiento;
use App\Modules\Ordenes\Application\Services\LugarDeLasPartes;
use App\Modules\Ordenes\Domain\Enums\AreaDesarme;
use App\Modules\Ordenes\Domain\Enums\EstadoEnvioADesarme;
use App\Modules\Ordenes\Domain\Enums\EstadoOrden;
use App\Modules\Ordenes\Domain\Enums\EstadoPedidoMovimiento;
use App\Modules\Ordenes\Domain\Models\EnvioADesarme;
use App\Modules\Ordenes\Domain\Models\OrdenDesarme;
use App\Modules\Ordenes\Domain\Models\PedidoMovimiento;
use App\Modules\Stock\Contracts\DesarmeDeVehiculos;
use App\Modules\Stock\Contracts\ParteDelVehiculo;
use App\Modules\Stock\Contracts\SituacionDeVehiculos;

/**
 * Lo que la pantalla de logística suma a cada vehículo (§6.1, E2-CAS-01): cuánto le queda por desarmar, sus pedidos a
 * las grúas con estado y responsable, si ya lo mandaron al desarme de interior y si se decidió compactarlo. Del partido,
 * una fila por parte: cada una tiene su lugar. Todo en lote: las mismas consultas con dos vehículos que con cincuenta.
 */
final readonly class LogisticaDeVehiculos
{
    public function __construct(
        private DesarmeDeVehiculos $desarme,
        private SituacionDeVehiculos $situaciones,
        private LugarDeLasPartes $lugares,
        private Encaminamiento $encaminamiento,
        private DatosDePresentacion $datos,
    ) {}

    /**
     * @param  list<CasoResumen>  $casos
     * @return list<array<string, mixed>>
     */
    public function de(array $casos): array
    {
        $casoIds = array_map(static fn (CasoResumen $caso): int => $caso->id, $casos);
        if ($casoIds === []) {
            return [];
        }

        $cuentas = $this->desarme->de($casoIds);
        $situaciones = $this->situaciones->de($casoIds);
        $pares = [];
        foreach ($situaciones as $casoId => $situacion) {
            // Entero, una unidad; partido, una por parte que sigue guardada.
            $pares[$casoId] = $situacion->estaPartido()
                ? array_values(array_filter($situacion->partes, static fn (ParteDelVehiculo $parte): bool => $parte->guardada))
                : [null];
        }
        $unidades = [];
        foreach ($pares as $casoId => $partes) {
            foreach ($partes as $parte) {
                $unidades[] = [$casoId, $parte?->id];
            }
        }
        $donde = $this->lugares->enLote($unidades);
        $pedidos = PedidoMovimiento::query()->whereIn('caso_id', $casoIds)->whereIn('estado', EstadoPedidoMovimiento::abiertos())->orderBy('id')->get();
        $envios = EnvioADesarme::query()->whereIn('caso_id', $casoIds)->orderBy('id')->get()
            ->keyBy(static fn (EnvioADesarme $e): string => LugarDeLasPartes::clave($e->caso_id, $e->estructura_id));
        $personas = $this->datos->personas($pedidos->pluck('responsable_id')->merge($envios->pluck('created_by')));
        $abiertas = OrdenDesarme::query()->toBase()->whereIn('caso_id', $casoIds)->whereIn('estado', EstadoOrden::abiertas())
            ->groupBy('caso_id')->selectRaw('caso_id, COUNT(*) AS n')->pluck('n', 'caso_id');
        $interior = [];

        return array_map(function (CasoResumen $caso) use ($cuentas, $situaciones, $pares, $donde, $pedidos, $envios, $personas, $abiertas, &$interior): array {
            $cuenta = $cuentas[$caso->id] ?? null;

            return [
                'caso_uuid' => $caso->uuid,
                'rp' => $caso->rp,
                'partido' => $situaciones[$caso->id]->estaPartido(),
                // Null = no tiene piezas cargadas todavía.
                'desarme' => $cuenta === null ? null : [
                    'cargadas' => $cuenta->total,
                    'le_quedan' => $cuenta->puestas,
                    'ya_salieron' => $cuenta->total - $cuenta->puestas,
                    'porcentaje' => $cuenta->porcentaje(),
                ],
                'ordenes_abiertas' => (int) ($abiertas[$caso->id] ?? 0),
                'unidades' => array_map(function (?ParteDelVehiculo $parte) use ($caso, $situaciones, $donde, $pedidos, $envios, $personas, &$interior): array {
                    $clave = LugarDeLasPartes::clave($caso->id, $parte?->id);
                    $lugar = $donde[$clave] ?? null;
                    $yaEstaAhi = $lugar?->ubicacionId !== null
                        && ($interior[$lugar->ubicacionId] ??= $this->encaminamiento->seDesarmaAhi($lugar->ubicacionId, AreaDesarme::Interior));
                    $envio = $envios->get($clave);
                    $compactacion = $situaciones[$caso->id]->compactacionDe($parte?->id);

                    return [
                        'parte' => $parte?->tipo,
                        'estructura_uuid' => $parte?->uuid,
                        'donde_esta' => $lugar?->etiqueta,
                        'se_desarma_el_interior_ahi' => $yaEstaAhi,
                        'pedidos_a_las_gruas' => array_values($pedidos->filter(static fn (PedidoMovimiento $p): bool => $p->caso_id === $caso->id && $p->estructura_id === $parte?->id)
                            ->map(fn (PedidoMovimiento $p): array => [
                                'uuid' => $p->uuid,
                                'estado' => $p->estado->value,
                                'estado_etiqueta' => $this->datos->etiqueta($p->estado),
                                'area' => $p->area->value,
                                'area_etiqueta' => $p->area->etiqueta(),
                                'responsable' => $p->responsable_id === null ? null : ($personas[$p->responsable_id] ?? null),
                                'pedido_at' => $p->created_at->toIso8601String(),
                                'tomado_at' => $p->tomado_at?->toIso8601String(),
                            ])->all()),
                        // El último envío al desarme de interior de esa unidad, esté como esté.
                        'envio_a_desarme' => $envio === null ? null : [
                            'uuid' => $envio->uuid,
                            'estado' => $envio->estado->value,
                            'estado_etiqueta' => $this->datos->etiqueta($envio->estado),
                            'mandado_por' => $personas[$envio->created_by] ?? null,
                            'mandado_at' => $envio->created_at->toIso8601String(),
                            'nota' => $envio->nota,
                        ],
                        'compactacion' => $compactacion,
                        // Las reglas del vehículo (Caso Complicado, anulado, 08) las contesta la acción al intentarlo.
                        'se_puede_mandar_a_desarmar' => $lugar?->ubicacionId !== null && ! $yaEstaAhi && $compactacion === null
                            && $envio?->estado !== EstadoEnvioADesarme::Pendiente,
                    ];
                }, $pares[$caso->id]),
            ];
        }, $casos);
    }
}
