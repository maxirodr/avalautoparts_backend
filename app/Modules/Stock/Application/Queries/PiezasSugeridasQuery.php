<?php

declare(strict_types=1);

namespace App\Modules\Stock\Application\Queries;

use App\Modules\Casos\Contracts\DatosDeVehiculos;
use App\Modules\Casos\Contracts\FotoDelVehiculo;
use App\Modules\Casos\Contracts\FotosDelCaso;
use App\Modules\Predio\Contracts\UbicacionDeVehiculos;
use App\Modules\Stock\Domain\Enums\ConfirmacionPieza;
use App\Modules\Stock\Domain\Enums\SituacionPieza;
use App\Modules\Stock\Domain\Models\Pieza;
use App\Modules\Tramites\Contracts\CatalogoPiezas;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

/** Para salir a confirmar vehículo por vehículo (§10): cuáles tienen piezas sugeridas y cuáles son. */
final readonly class PiezasSugeridasQuery
{
    public function __construct(
        private DatosDeVehiculos $vehiculos,
        private UbicacionDeVehiculos $lugares,
        private CatalogoPiezas $catalogo,
        private FotosDelCaso $fotos,
    ) {}

    /** @return LengthAwarePaginator<int, array{uuid: string|null, rp: int|null, dominio: string|null, marca: string|null, modelo: string|null, anio: int|null, ubicacion: string|null, foto_url_miniatura: string|null, sugeridas: int}> */
    public function vehiculos(int $porPagina): LengthAwarePaginator
    {
        $pagina = Pieza::query()
            ->where('confirmacion', ConfirmacionPieza::Sugerida)
            ->where('situacion', SituacionPieza::Puesta)
            ->whereNotNull('caso_id')
            ->groupBy('caso_id', 'rp')
            ->selectRaw('caso_id, rp, COUNT(*) AS sugeridas')
            ->orderBy('rp')
            ->paginate($porPagina);

        $casoIds = array_values($pagina->getCollection()->map(fn (Pieza $fila): int => (int) $fila->caso_id)->all());
        $vehiculos = $this->vehiculos->de($casoIds);
        $lugares = $this->lugares->actuales($casoIds);
        $fotos = $this->fotos->de($casoIds);

        return $pagina->through(function (Pieza $fila) use ($vehiculos, $lugares, $fotos): array {
            $casoId = (int) $fila->caso_id;
            $vehiculo = $vehiculos[$casoId] ?? null;

            return [
                'uuid' => $vehiculo?->casoUuid,
                'rp' => $fila->rp,
                'dominio' => $vehiculo?->dominio,
                'marca' => $vehiculo?->marca,
                'modelo' => $vehiculo?->modelo,
                'anio' => $vehiculo?->anio,
                'ubicacion' => ($lugares[$casoId] ?? null)?->etiqueta,
                'foto_url_miniatura' => ($fotos[$casoId][0] ?? null)?->paraMostrar()['url_miniatura'],
                'sugeridas' => (int) $fila->getAttribute('sugeridas'),
            ];
        });
    }

    /** @return array{vehiculo: array<string, mixed>, piezas: list<array<string, mixed>>} con las fotos del vehículo, para confirmar mirando */
    public function delVehiculo(int $casoId): array
    {
        $piezas = Pieza::query()
            ->where('caso_id', $casoId)
            ->where('confirmacion', ConfirmacionPieza::Sugerida)
            ->where('situacion', SituacionPieza::Puesta)
            ->orderBy('id')->get();
        $catalogo = $this->catalogo->porIds(array_values($piezas->pluck('pieza_catalogo_id')->unique()->all()));

        $vehiculo = $this->vehiculos->de([$casoId])[$casoId] ?? null;

        return ['vehiculo' => [
            'uuid' => $vehiculo?->casoUuid,
            'rp' => $vehiculo?->rp,
            'dominio' => $vehiculo?->dominio,
            'marca' => $vehiculo?->marca,
            'modelo' => $vehiculo?->modelo,
            'anio' => $vehiculo?->anio,
            'ubicacion' => ($this->lugares->actuales([$casoId])[$casoId] ?? null)?->etiqueta,
            'fotos' => array_map(fn (FotoDelVehiculo $foto): array => $foto->paraMostrar(), $this->fotos->de([$casoId])[$casoId] ?? []),
        ], 'piezas' => array_values($piezas->map(fn (Pieza $pieza): array => [
            'uuid' => $pieza->uuid,
            'nombre' => ($catalogo[$pieza->pieza_catalogo_id] ?? null)?->descripcion,
            'con_documentacion' => $pieza->con_documentacion,
        ])->all())];
    }
}
