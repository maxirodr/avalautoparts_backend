<?php

declare(strict_types=1);

namespace App\Modules\Stock\Application\Services;

use App\Modules\Casos\Contracts\DatosDeVehiculos;
use App\Modules\Casos\Contracts\FotosDelCaso;
use App\Modules\Predio\Contracts\UbicacionActual;
use App\Modules\Predio\Contracts\UbicacionDeVehiculos;
use App\Modules\Predio\Contracts\Ubicaciones;
use App\Modules\Stock\Domain\Enums\ConfirmacionPieza;
use App\Modules\Stock\Domain\Enums\EstadoComercialPieza;
use App\Modules\Stock\Domain\Enums\OrigenPieza;
use App\Modules\Stock\Domain\Enums\SituacionPieza;
use App\Modules\Stock\Domain\Models\Estanteria;
use App\Modules\Stock\Domain\Models\EstructuraVehiculo;
use App\Modules\Stock\Domain\Models\Pieza;
use App\Modules\Tramites\Contracts\CatalogoPiezas;
use App\Modules\Tramites\Contracts\ObleasDePiezas;
use App\Modules\Tramites\Contracts\TramiteDeCaso;
use App\Shared\Obleas\NumeroOblea;
use Illuminate\Database\Eloquent\Collection;

/**
 * Arma la fila completa del mostrador de cada pieza leyendo de las fuentes (ADR-008 §2): nunca aplica deltas,
 * por eso el resultado no depende del orden ni de cuántas veces se repita. La descartada, la entregada y la
 * compactada no tienen fila: salen de la consulta y siguen en `piezas` con su historia.
 */
final class FilasDelMostrador
{
    public const string SIN_UBICACION = 'Sin ubicación cargada';

    /** Los tres grupos (§6.4, D-307): suelta, o la parte del vehículo partido donde sigue puesta (chasis, cabina). */
    public const string GRUPO_SUELTA = 'suelta';

    /** @var array<int, string> nombre de cada ubicación, para no pedirlo por pieza */
    private array $nombres = [];

    public function __construct(
        private readonly DatosDeVehiculos $vehiculos,
        private readonly UbicacionDeVehiculos $lugares,
        private readonly Ubicaciones $ubicaciones,
        private readonly CatalogoPiezas $catalogo,
        private readonly ObleasDePiezas $obleas,
        private readonly TramiteDeCaso $tramites,
        private readonly FotosDelCaso $fotos,
        private readonly LugaresDeEstructuras $estructuras,
    ) {}

    /**
     * @param  Collection<int, Pieza>  $piezas
     * @return array<int, array<string, mixed>> por pieza_id, solo las que se muestran
     */
    public function de(Collection $piezas): array
    {
        $visibles = $piezas->filter(self::seMuestra(...));
        $porLlegar = $visibles->filter(static fn (Pieza $p): bool => $p->origen === OrigenPieza::PlanillaEnte
            && $p->recepcion_uuid === null && $p->situacion === SituacionPieza::Puesta)->pluck('id')->flip()->all();

        // La planilla del ente puede llegar antes que el vehículo: sus piezas se ofrecen recién cuando está (§6.2).
        return array_filter(
            $this->todas($visibles),
            static fn (array $fila): bool => ! isset($porLlegar[$fila['pieza_id']]) || $fila['ubicacion_id'] !== null,
        );
    }

    /**
     * @param  Collection<int, Pieza>  $piezas
     * @return array<int, array<string, mixed>> por pieza_id, se muestren o no
     */
    public function todas(Collection $piezas): array
    {
        $piezas->loadMissing(['estanteria', 'fotos.archivo', 'estructura']);
        $casoIds = array_values($piezas->pluck('caso_id')->filter()->unique()->all());
        $vehiculos = $this->vehiculos->de($casoIds);
        $lugares = $this->lugares->actuales($casoIds);
        $fotos = $this->fotos->de($casoIds);
        $catalogo = $this->catalogo->porIds(array_values($piezas->pluck('pieza_catalogo_id')->unique()->all()));
        $obleas = $this->obleas->numeros(array_values($piezas->pluck('id')->all()));

        $pasos = $this->tramites->pasos($casoIds);
        $partes = $this->estructuras->de(array_values($piezas->pluck('estructura_id')->filter()->unique()->all()));
        $etiquetasDePartes = $this->estructuras->etiquetas($partes);

        $filas = [];
        foreach ($piezas as $pieza) {
            $vehiculo = $pieza->caso_id === null ? null : ($vehiculos[$pieza->caso_id] ?? null);
            $oblea = $obleas[$pieza->id] ?? null;
            $propia = $pieza->fotos->first()?->archivo;
            $delVehiculo = $pieza->caso_id === null ? null : ($fotos[$pieza->caso_id][0] ?? null);

            $fila = [
                'pieza_id' => $pieza->id,
                'pieza_uuid' => $pieza->uuid,
                'caso_id' => $pieza->caso_id,
                'rp' => $pieza->rp,
                'oblea_numero' => $oblea,
                'oblea_sin_ceros' => $oblea === null ? null : NumeroOblea::identidadDeLectura($oblea),
                'codigo_historico' => $pieza->codigo_interno_legado,
                'pieza_catalogo_id' => $pieza->pieza_catalogo_id,
                'nombre_pieza' => ($catalogo[$pieza->pieza_catalogo_id] ?? null)->descripcion ?? '',
                'grupo' => $pieza->estructura?->tipo->value ?? self::GRUPO_SUELTA,
                'es_corte' => false,
                'marca_id' => $vehiculo?->marcaId,
                'modelo_id' => $vehiculo?->modeloId,
                'marca' => $vehiculo?->marca,
                'modelo' => $vehiculo?->modelo,
                'version' => $vehiculo?->version,
                'anio' => $vehiculo?->anio,
                'combustible' => $vehiculo?->combustible,
                'tipo_vehiculo' => $vehiculo?->tipoVehiculo,
                'confirmacion' => $pieza->confirmacion->value,
                'con_documentacion' => $pieza->con_documentacion,
                'estado_pieza' => $pieza->situacion->value,
                'conservacion' => $pieza->estado_conservacion?->value,
                'foto_archivo_uuid' => $propia->uuid ?? $delVehiculo?->archivoUuid,
                'foto_es_del_caso' => $propia === null && $delVehiculo !== null,
                'habilitada' => $pieza->habilitacion->dejaVender(),
                // Solo mientras falta: en la habilitada ya no hay nada que esperar (§6.3).
                'paso_tramite' => $pieza->habilitacion->dejaVender() ? null : ($pasos[$pieza->caso_id] ?? null),
                ...($pieza->estructura === null
                    ? $this->donde($pieza, $pieza->caso_id === null ? null : ($lugares[$pieza->caso_id] ?? null))
                    : $this->enSuParte($pieza->estructura, $partes[$pieza->estructura->id] ?? null, $etiquetasDePartes[$pieza->estructura->id] ?? null)),
            ];
            $filas[$pieza->id] = $fila + ['version_fuente' => crc32((string) json_encode($fila))];
        }

        return $filas;
    }

    private static function seMuestra(Pieza $pieza): bool
    {
        // Lo vendido por el sistema anterior ya se descontó del stock (§10): el mostrador no lo ofrece.
        return $pieza->confirmacion !== ConfirmacionPieza::Descartada
            && $pieza->estado_comercial !== EstadoComercialPieza::Vendida
            && $pieza->situacion->visibleEnMostrador();
    }

    /** @return array<string, mixed> */
    private function donde(Pieza $pieza, ?UbicacionActual $lugar): array
    {
        if ($pieza->estanteria instanceof Estanteria) {
            return $this->lugar('estanteria', $pieza->estanteria->ubicacion_id, $pieza->estanteria->id, null, null,
                "{$this->nombreDe($pieza->estanteria->ubicacion_id)} · {$pieza->estanteria->nombre}");
        }

        if ($pieza->situacion === SituacionPieza::Puesta) {
            return $this->lugar('vehiculo', $lugar?->ubicacionId, null, $lugar?->zonaId, $lugar?->sectorId, $lugar->etiqueta ?? self::SIN_UBICACION);
        }

        return $this->lugar('estanteria', $pieza->ubicacion_id, null, null, null,
            $pieza->ubicacion_id === null ? self::SIN_UBICACION : $this->nombreDe($pieza->ubicacion_id));
    }

    /**
     * La pieza puesta en una parte del vehículo partido está donde está esa parte y se mueve con ella (D-307).
     *
     * @return array<string, mixed>
     */
    private function enSuParte(EstructuraVehiculo $parte, ?UbicacionActual $lugar, ?string $etiqueta): array
    {
        return ['estructura_id' => $parte->id] + $this->lugar('estructura', $lugar?->ubicacionId, null, $lugar?->zonaId, $lugar?->sectorId,
            "{$parte->tipo->nombre()} · ".($etiqueta ?? self::SIN_UBICACION));
    }

    /** @return array<string, mixed> */
    private function lugar(string $donde, ?int $ubicacionId, ?int $estanteriaId, ?int $zonaId, ?int $sectorId, string $etiqueta): array
    {
        return [
            'donde' => $donde,
            'ubicacion_id' => $ubicacionId,
            'estanteria_id' => $estanteriaId,
            'estructura_id' => null,
            'zona_id' => $zonaId,
            'sector_id' => $sectorId,
            'etiqueta_ubicacion' => $etiqueta,
        ];
    }

    private function nombreDe(int $ubicacionId): string
    {
        return $this->nombres[$ubicacionId] ??= $this->ubicaciones->porId($ubicacionId)->nombre ?? self::SIN_UBICACION;
    }
}
