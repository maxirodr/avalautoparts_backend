<?php

declare(strict_types=1);

namespace App\Modules\Tramites\Application\Services;

use App\Modules\Tramites\Contracts\PiezasDelEnte;
use App\Modules\Tramites\Domain\Enums\CircuitoBaja;
use App\Modules\Tramites\Domain\Enums\ObleaEstado;
use App\Modules\Tramites\Domain\Enums\ResultadoFila;
use App\Modules\Tramites\Domain\Models\Oblea;
use App\Modules\Tramites\Domain\Models\PlanillaEnte;
use App\Modules\Tramites\Domain\Models\PlanillaEnteFila;
use App\Modules\Tramites\Domain\Models\Tramite;
use App\Modules\Tramites\Domain\Models\TramitePieza;
use App\Modules\Tramites\Domain\Planillas\TipoPlanillaEnte;
use App\Shared\Obleas\NumeroOblea;
use Illuminate\Support\Collection;

/**
 * Las validaciones de cada renglón contra lo que hay hoy en el sistema (ADR-009 §4): el número, el catálogo, lo que
 * Aval declaró y de quién es esa oblea. Deja el resultado puesto en cada renglón, sin guardarlo. Los renglones que
 * ya pasaron al stock no se vuelven a mirar.
 */
final readonly class RevisionDePlanilla
{
    public function __construct(private PiezasDelEnte $stock) {}

    public function revisar(PlanillaEnte $planilla, Tramite $tramite): void
    {
        $planilla->loadMissing('filas.piezaCatalogo');
        $declaradas = $tramite->piezas()->get()->keyBy('pieza_catalogo_id');
        $obleas = $this->obleas($planilla->filas);
        $piezasConOblea = $this->stock->delVehiculo($tramite->caso_id, array_values(array_filter($obleas->pluck('pieza_id')->all())));
        $porNumero = array_count_values($planilla->filas->map(static fn (PlanillaEnteFila $f): string => $f->numero()?->identidad() ?? '-')->all());
        $porPieza = array_count_values($planilla->filas->pluck('pieza_catalogo_id')->filter()->all());

        foreach ($planilla->filas as $fila) {
            if ($fila->yaPasoAlStock()) {
                continue;
            }

            $numero = $fila->numero();
            $oblea = $numero === null ? null : $obleas->get($numero->identidad());
            [$resultado, $detalle] = $this->delNumero($numero, $tramite->circuito, $porNumero)
                ?? $this->deLaOblea($fila, $oblea, $tramite, $piezasConOblea)
                ?? $this->deLaPieza($fila, $declaradas->get($fila->pieza_catalogo_id), $numero, $porPieza)
                ?? [ResultadoFila::Ok, null];

            $fila->forceFill(['resultado' => $resultado, 'detalle' => $detalle]);
        }
    }

    /**
     * @param  Collection<int, PlanillaEnteFila>  $filas
     * @return Collection<string, Oblea>
     */
    private function obleas(Collection $filas): Collection
    {
        $identidades = $filas->map(static fn (PlanillaEnteFila $f): ?string => $f->numero()?->identidad())->filter()->unique()->values()->all();

        return Oblea::query()->whereIn('numero_sin_ceros', $identidades)->get()->toBase()->keyBy('numero_sin_ceros');
    }

    /**
     * @param  array<string, int>  $porNumero
     * @return array{ResultadoFila, string}|null
     */
    private function delNumero(?NumeroOblea $numero, CircuitoBaja $circuito, array $porNumero): ?array
    {
        return match (true) {
            $numero === null => [ResultadoFila::NumeroInvalido, 'El número no es de ninguna oblea conocida.'],
            $numero->formato()->clave() !== TipoPlanillaEnte::from($circuito->value)->formatoDeOblea() => [ResultadoFila::NumeroInvalido, 'El número no tiene la forma de las obleas de esta planilla.'],
            $porNumero[$numero->identidad()] > 1 => [ResultadoFila::ObleaDuplicada, 'La planilla trae este número más de una vez.'],
            default => null,
        };
    }

    /**
     * En la baja física las emite el ente con la planilla; en la digital tienen que estar en el stock propio.
     *
     * @param  array<int, int>  $piezasConOblea  pieza → pieza del catálogo, solo las de este vehículo
     * @return array{ResultadoFila, string}|null
     */
    private function deLaOblea(PlanillaEnteFila $fila, ?Oblea $oblea, Tramite $tramite, array $piezasConOblea): ?array
    {
        if ($oblea?->pieza_id !== null) {
            $esLaMisma = $fila->pieza_catalogo_id === null || ($piezasConOblea[$oblea->pieza_id] ?? null) === $fila->pieza_catalogo_id;

            return isset($piezasConOblea[$oblea->pieza_id]) && $esLaMisma
                ? null
                : [ResultadoFila::ObleaDuplicada, 'Esta oblea ya es de otra pieza, y eso no se cambia.'];
        }

        if ($tramite->circuito === CircuitoBaja::DigitalIpv) {
            return match ($oblea?->estado) {
                ObleaEstado::Disponible => null,
                null => [ResultadoFila::ObleaSinStock, 'Esta oblea no está cargada en el stock de obleas.'],
                default => [ResultadoFila::ObleaSinStock, 'Esta oblea no está disponible en el stock de obleas.'],
            };
        }

        return $oblea === null || $oblea->estado->puedePasarA(ObleaEstado::Asignada)
            ? null
            : [ResultadoFila::ObleaDuplicada, 'Esta oblea figura dada de baja en el sistema.'];
    }

    /**
     * @param  array<array-key, int>  $porPieza  cuántos renglones hay por pieza del catálogo
     * @return array{ResultadoFila, string}|null
     */
    private function deLaPieza(PlanillaEnteFila $fila, ?TramitePieza $declarada, ?NumeroOblea $numero, array $porPieza): ?array
    {
        if ($fila->pieza_catalogo_id === null || $fila->piezaCatalogo === null) {
            return [ResultadoFila::CodigoDesconocido, 'No se encontró esta pieza en el catálogo: elegí cuál es.'];
        }

        if ($declarada?->numero_etiqueta !== null && $numero !== null && NumeroOblea::identidadDeLectura($declarada->numero_etiqueta) !== $numero->identidad()) {
            return [ResultadoFila::PiezaConOtraOblea, "Esta pieza ya tiene la oblea {$declarada->numero_etiqueta}, y eso no se cambia."];
        }

        return match (true) {
            $porPieza[$fila->pieza_catalogo_id] > 1 => [ResultadoFila::PiezaRepetida, 'Hay más de un renglón con esta misma pieza.'],
            $declarada !== null || $fila->resuelta_at !== null => null,
            ! $fila->piezaCatalogo->activo => [ResultadoFila::PiezaNoPedida, 'Esta pieza no está entre las que se piden hoy.'],
            default => [ResultadoFila::NoDeclarada, 'El ente la trae, pero no estaba en la lista de piezas de este vehículo.'],
        };
    }
}
