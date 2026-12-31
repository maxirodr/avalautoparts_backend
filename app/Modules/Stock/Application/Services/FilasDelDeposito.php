<?php

declare(strict_types=1);

namespace App\Modules\Stock\Application\Services;

use App\Modules\Casos\Contracts\DatosDeVehiculos;
use App\Modules\Stock\Domain\Models\FotoPieza;
use App\Modules\Stock\Domain\Models\Pieza;
use App\Modules\Tramites\Contracts\CatalogoPiezas;
use App\Modules\Tramites\Contracts\ObleasDePiezas;
use App\Modules\Tramites\Contracts\TramiteDeCaso;
use Illuminate\Support\Collection;

/** Cómo ve el depósito cada pieza: qué es, de qué vehículo, su oblea si el trámite ya deja pegarla y dónde está. */
final readonly class FilasDelDeposito
{
    public function __construct(
        private CatalogoPiezas $catalogo,
        private DatosDeVehiculos $vehiculos,
        private ObleasDePiezas $obleas,
        private TramiteDeCaso $tramites,
        private LugarDePieza $lugares,
    ) {}

    /**
     * @param  Collection<int, Pieza>  $piezas
     * @return list<array<string, mixed>>
     */
    public function de(Collection $piezas): array
    {
        $casoIds = array_values(array_unique(array_filter($piezas->pluck('caso_id')->all(), is_int(...))));
        $catalogo = $this->catalogo->porIds(array_values(array_unique($piezas->pluck('pieza_catalogo_id')->all())));
        $vehiculos = $this->vehiculos->de($casoIds);
        $pasos = $this->tramites->pasos($casoIds);
        $fotos = FotoPieza::query()->whereIn('pieza_id', $piezas->pluck('id')->all())->selectRaw('pieza_id, COUNT(*) as n')
            ->groupBy('pieza_id')->pluck('n', 'pieza_id');

        return array_values($piezas->map(function (Pieza $pieza) use ($catalogo, $vehiculos, $pasos, $fotos): array {
            $vehiculo = $pieza->caso_id === null ? null : ($vehiculos[$pieza->caso_id] ?? null);
            $oblea = $this->obleas->deLaPieza($pieza->id);

            return [
                'uuid' => $pieza->uuid,
                'nombre' => isset($catalogo[$pieza->pieza_catalogo_id]) ? $catalogo[$pieza->pieza_catalogo_id]->descripcion : 'Pieza',
                'rp' => $pieza->rp,
                'caso_uuid' => $vehiculo?->casoUuid,
                'vehiculo' => $vehiculo === null ? null : trim(implode(' ', array_filter([$vehiculo->marca, $vehiculo->modelo, $vehiculo->anio === null ? null : (string) $vehiculo->anio]))),
                'con_documentacion' => $pieza->con_documentacion,
                'identificacion' => $oblea->numero ?? $pieza->identificacionSinOblea(),
                'habilitacion' => $pieza->habilitacion->value,
                'paso_tramite' => $pieza->caso_id === null ? null : ($pasos[$pieza->caso_id] ?? null),
                'oblea' => $oblea === null ? null : [
                    'numero' => $oblea->numero,
                    'pegada' => $oblea->pegada,
                    'perdida' => $oblea->perdida,
                    'se_puede_pegar' => $oblea->sePuedePegar,
                ],
                'situacion' => $pieza->situacion->value,
                'recibida' => $pieza->recibida_at !== null,
                'donde' => $this->lugares->texto($pieza),
                'estado_conservacion' => $pieza->estado_conservacion?->value,
                'observacion' => $pieza->observacion,
                'solo_venta_directa' => $pieza->solo_venta_directa,
                'fotos' => (int) ($fotos[$pieza->id] ?? 0),
            ];
        })->all());
    }
}
