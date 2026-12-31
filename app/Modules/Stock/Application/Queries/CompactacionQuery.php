<?php

declare(strict_types=1);

namespace App\Modules\Stock\Application\Queries;

use App\Modules\Casos\Contracts\BajaRegistral;
use App\Modules\Predio\Contracts\UbicacionDeEstructuras;
use App\Modules\Predio\Contracts\UbicacionDeVehiculos;
use App\Modules\Stock\Application\Data\UnidadACompactar;
use App\Modules\Stock\Application\Services\ControlesDeCompactacion;
use App\Modules\Stock\Application\Services\FilasDeCompactacion;
use App\Modules\Stock\Application\Services\FilasDelDeposito;
use App\Modules\Stock\Domain\Enums\ConfirmacionPieza;
use App\Modules\Stock\Domain\Enums\EstadoCompactacion;
use App\Modules\Stock\Domain\Enums\EstadoEstructura;
use App\Modules\Stock\Domain\Enums\EstadoFaltante;
use App\Modules\Stock\Domain\Enums\SituacionPieza;
use App\Modules\Stock\Domain\Models\Compactacion;
use App\Modules\Stock\Domain\Models\EstructuraVehiculo;
use App\Modules\Stock\Domain\Models\Pieza;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

/**
 * La compactación (§6.4, C.4 *Compactación y chatarra*): la lista de candidatos —los vehículos dados de baja que siguen
 * parados en un predio o en el depósito—, el detalle de cada uno antes de marcarlo y lo ya marcado, que sigue ocupando
 * su lugar hasta que se lo llevan.
 */
final readonly class CompactacionQuery
{
    public function __construct(
        private BajaRegistral $bajas,
        private UbicacionDeVehiculos $vehiculos,
        private UbicacionDeEstructuras $estructuras,
        private FilasDeCompactacion $filas,
        private ControlesDeCompactacion $controles,
        private FilasDelDeposito $piezas,
    ) {}

    /**
     * Primero a los que menos les queda puesto: «normalmente, porque ya no queda nada por recuperar».
     *
     * @return LengthAwarePaginator<int, array<string, mixed>>
     */
    public function candidatos(int $pagina, int $porPagina): LengthAwarePaginator
    {
        $unidades = $this->unidadesPresentes($this->bajas->todosLosDadosDeBaja());
        $puestas = $this->puestasPorUnidad(array_values(array_unique(array_map(static fn (UnidadACompactar $u): int => $u->casoId, $unidades))));
        usort($unidades, static fn (UnidadACompactar $a, UnidadACompactar $b): int => [$puestas[$a->clave()] ?? 0, $a->casoId, $a->parte?->id]
            <=> [$puestas[$b->clave()] ?? 0, $b->casoId, $b->parte?->id]);

        return new LengthAwarePaginator(
            $this->filas->de(array_slice($unidades, (max(1, $pagina) - 1) * $porPagina, $porPagina)),
            count($unidades), $porPagina, max(1, $pagina),
        );
    }

    /**
     * El detalle antes de marcar: la cuenta, lo que sigue puesto pieza por pieza y lo que falta.
     *
     * @return array<string, mixed>
     */
    public function delVehiculo(int $casoId): array
    {
        $partes = EstructuraVehiculo::query()->where('caso_id', $casoId)->orderBy('id')->get();
        $unidades = $partes->isEmpty()
            ? [new UnidadACompactar($casoId)]
            : array_values($partes->map(static fn (EstructuraVehiculo $p): UnidadACompactar => new UnidadACompactar($casoId, $p))->all());
        $delVehiculo = Pieza::query()->with('estanteria')->where('caso_id', $casoId)->where('confirmacion', '!=', ConfirmacionPieza::Descartada);

        return [
            'dado_de_baja' => $this->bajas->dadosDeBaja([$casoId]) !== [],
            'partido' => $partes->isNotEmpty(),
            // Una fila si está entero; partido, una por parte: cada una se marca por separado (D-307).
            'a_compactar' => array_map(function (array $fila, UnidadACompactar $unidad): array {
                $control = $this->controles->de($unidad->casoId, $unidad->parte?->id);
                $conOrden = array_flip($control->conOrdenAbierta);

                return [...$fila, 'sigue_puesto' => array_map(
                    static fn (array $pieza, Pieza $p): array => [...$pieza, 'estado_comercial' => $p->estado_comercial->value, 'con_orden_abierta' => isset($conOrden[$p->id])],
                    $this->piezas->de($control->puestas), $control->puestas->all(),
                )];
            }, $this->filas->de($unidades), $unidades),
            'faltantes' => $this->piezas->de((clone $delVehiculo)->whereIn('id', DB::table('faltantes')->where('estado', '!=', EstadoFaltante::Resuelto->value)->select('pieza_id'))->orderBy('id')->get()),
            'en_deposito' => $this->piezas->de((clone $delVehiculo)->whereIn('situacion', [SituacionPieza::Desarmada, SituacionPieza::EnEstanteria, SituacionPieza::EnTransito])->orderBy('id')->get()),
        ];
    }

    /**
     * Lo marcado, lo que espera a un superior o lo que ya se llevaron.
     *
     * @return LengthAwarePaginator<int, array<string, mixed>>
     */
    public function listado(EstadoCompactacion $estado, int $porPagina): LengthAwarePaginator
    {
        $pagina = Compactacion::query()->with('estructura')->where('estado', $estado)->orderByDesc('id')->paginate($porPagina);
        $filas = $this->filas->de(array_values($pagina->getCollection()
            ->map(static fn (Compactacion $c): UnidadACompactar => new UnidadACompactar($c->caso_id, $c->estructura))->all()));

        // La fila lleva la compactación de la lista: una no autorizada ya no es la vigente del vehículo.
        foreach ($pagina->getCollection()->values() as $i => $compactacion) {
            $filas[$i]['compactacion'] = FilasDeCompactacion::compactacion($compactacion);
        }

        return new LengthAwarePaginator($filas, $pagina->total(), $pagina->perPage(), $pagina->currentPage());
    }

    /**
     * Lo que hoy está parado en algún lugar: el vehículo entero, o cada parte guardada del partido.
     *
     * @param  list<int>  $casoIds
     * @return list<UnidadACompactar>
     */
    private function unidadesPresentes(array $casoIds): array
    {
        $partes = EstructuraVehiculo::query()->whereIn('caso_id', $casoIds)->orderBy('id')->get();
        $lugaresDePartes = $this->estructuras->actuales(array_values($partes->pluck('id')->all()));
        $partidos = array_flip($partes->pluck('caso_id')->all());
        $enteros = $this->vehiculos->actuales(array_values(array_filter($casoIds, static fn (int $id): bool => ! isset($partidos[$id]))));

        return [
            ...array_map(static fn (int $casoId): UnidadACompactar => new UnidadACompactar($casoId),
                array_keys(array_filter($enteros, static fn ($lugar): bool => $lugar->ubicacionId !== null))),
            ...array_values($partes->filter(static fn (EstructuraVehiculo $p): bool => $p->estado === EstadoEstructura::Guardada
                && ($lugaresDePartes[$p->id] ?? null)?->ubicacionId !== null)
                ->map(static fn (EstructuraVehiculo $p): UnidadACompactar => new UnidadACompactar($p->caso_id, $p))->all()),
        ];
    }

    /**
     * @param  list<int>  $casoIds
     * @return array<string, int> por clave de la unidad
     */
    private function puestasPorUnidad(array $casoIds): array
    {
        $cuenta = [];
        $filas = DB::table('piezas')->whereIn('caso_id', $casoIds)->where('situacion', SituacionPieza::Puesta->value)
            ->where('confirmacion', '!=', ConfirmacionPieza::Descartada->value)
            ->groupBy('caso_id', 'estructura_id')->selectRaw('caso_id, estructura_id, COUNT(*) AS n')->get();
        foreach ($filas as $fila) {
            $cuenta[UnidadACompactar::claveDe((int) $fila->caso_id, $fila->estructura_id === null ? null : (int) $fila->estructura_id)] = (int) $fila->n;
        }

        return $cuenta;
    }
}
