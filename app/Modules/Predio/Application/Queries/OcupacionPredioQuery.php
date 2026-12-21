<?php

declare(strict_types=1);

namespace App\Modules\Predio\Application\Queries;

use App\Modules\Predio\Domain\Models\Recepcion;
use App\Modules\Predio\Domain\Models\Sector;
use App\Modules\Predio\Domain\Models\Ubicacion;
use App\Modules\Predio\Domain\Models\UbicacionVehiculo;
use App\Modules\Predio\Domain\Models\Zona;
use App\Modules\Predio\Domain\Rules\TopeDeLugar;
use App\Shared\Calendario\CalendarioHabil;
use Carbon\CarbonImmutable;

/**
 * Cómo está ocupado el predio (§6.2, C.3; modelo de datos §15.2): un agregado sobre las ubicaciones vigentes,
 * sin materializar. Un vehículo marcado para compactar sigue contando hasta que se lo llevan (invariante 5):
 * acá solo cuenta `retirado_at IS NULL`. Una zona o un sector desactivado se sigue viendo mientras tenga
 * vehículos adentro (ninguno desaparece de la vista), pero ya no se puede elegir.
 */
final class OcupacionPredioQuery
{
    /**
     * Los predios activos con sus zonas y sectores activos, y lo ocupado y libre en cada uno.
     *
     * @return list<array{uuid: string, nombre: string, tope: int, ocupados: int, libres: int, zonas: list<array{uuid: string, letra: string, nombre: string|null, tope: int, ocupados: int, libres: int, sectores: list<array{uuid: string, numero: int|null, etiqueta: string, es_provisorio: bool, tope: int|null, ocupados: int, libres: int|null, lleno: bool}>}>}>
     */
    public function porPredio(?int $ubicacionId = null): array
    {
        $ocupados = $this->ocupadosPorSector();
        $sectoresConAutos = array_keys($ocupados);
        $zonasConAutos = Sector::query()->whereKey($sectoresConAutos)->distinct()->pluck('zona_id')->all();
        $zonasALaVista = fn ($q) => $q->where(fn ($q) => $q->where('activo', true)->orWhereIn('id', $zonasConAutos));

        $ubicaciones = Ubicacion::query()
            ->where('activo', true)
            ->when($ubicacionId !== null, fn ($q) => $q->whereKey($ubicacionId))
            ->whereHas('zonas', $zonasALaVista)
            ->with(['zonas' => fn ($q) => $zonasALaVista($q)->orderBy('orden')->orderBy('letra')->with([
                'sectores' => fn ($q) => $q->where(fn ($q) => $q->where('activo', true)->orWhereIn('id', $sectoresConAutos))->orderByDesc('es_provisorio')->orderBy('numero'),
            ])])
            ->orderBy('orden')
            ->get();

        $predios = [];
        foreach ($ubicaciones as $ubicacion) {
            $zonas = [];
            $topePredio = 0;
            $ocupadosPredio = 0;

            foreach ($ubicacion->zonas as $zona) {
                $fila = $this->zona($zona, $ocupados);
                $zonas[] = $fila;
                $topePredio += $fila['tope'];
                $ocupadosPredio += $fila['ocupados'];
            }

            $predios[] = [
                'uuid' => $ubicacion->uuid,
                'nombre' => $ubicacion->nombre,
                'tope' => $topePredio,
                'ocupados' => $ocupadosPredio,
                'libres' => max($topePredio - $ocupadosPredio, 0),
                'zonas' => $zonas,
            ];
        }

        return $predios;
    }

    /**
     * @param  array<int, int>  $ocupados
     * @return array{uuid: string, letra: string, nombre: string|null, tope: int, ocupados: int, libres: int, sectores: list<array{uuid: string, numero: int|null, etiqueta: string, es_provisorio: bool, tope: int|null, ocupados: int, libres: int|null, lleno: bool}>}
     */
    private function zona(Zona $zona, array $ocupados): array
    {
        $ocupadosZona = 0;
        $sectores = [];

        foreach ($zona->sectores as $sector) {
            $enSector = $ocupados[$sector->id] ?? 0;
            if (! $sector->es_provisorio) {
                $ocupadosZona += $enSector;
            }
            $sectores[] = $this->sector($sector, $zona, $enSector);
        }

        $zonaLlena = $ocupadosZona >= $zona->tope;
        foreach ($sectores as $i => $sector) {
            $sectores[$i]['lleno'] = $sector['lleno'] || ! $zona->activo || ($zonaLlena && ! $sector['es_provisorio']);
        }

        return [
            'uuid' => $zona->uuid,
            'letra' => $zona->letra,
            'nombre' => $zona->nombre,
            'tope' => $zona->tope,
            'ocupados' => $ocupadosZona,
            'libres' => (int) TopeDeLugar::libres($zona->tope, $ocupadosZona),
            'sectores' => $sectores,
        ];
    }

    /** @return array{uuid: string, numero: int|null, etiqueta: string, es_provisorio: bool, tope: int|null, ocupados: int, libres: int|null, lleno: bool} */
    private function sector(Sector $sector, Zona $zona, int $ocupados): array
    {
        $libres = TopeDeLugar::libres($sector->tope, $ocupados);

        return [
            'uuid' => $sector->uuid,
            'numero' => $sector->numero,
            'etiqueta' => $sector->etiqueta($zona->letra),
            'es_provisorio' => $sector->es_provisorio,
            'tope' => $sector->tope,
            'ocupados' => $ocupados,
            'libres' => $libres,
            'lleno' => $libres === 0 || ! $sector->activo,
        ];
    }

    /** Recibidos en el día, con el día de la Argentina. */
    public function recibidosHoy(): int
    {
        $hoy = CarbonImmutable::now(CalendarioHabil::ZONA_HORARIA)->startOfDay();

        return Recepcion::query()
            ->where('recibida_at', '>=', $hoy->utc())
            ->where('recibida_at', '<', $hoy->addDay()->utc())
            ->count();
    }

    /** Llegaron sin estar cargados y administración todavía no los completó (§6.2). */
    public function sinIdentificar(): int
    {
        return Recepcion::query()->where('por_identificar', true)->whereNull('identificada_at')->count();
    }

    /** @return array<int, int> sector_id → vehículos parados hoy */
    private function ocupadosPorSector(): array
    {
        /** @var array<int, int> */
        return UbicacionVehiculo::query()->vigentes()
            ->whereNotNull('sector_id')
            ->groupBy('sector_id')
            ->selectRaw('sector_id, COUNT(*) as ocupados')
            ->pluck('ocupados', 'sector_id')
            ->map(fn (mixed $n): int => (int) $n)
            ->all();
    }
}
