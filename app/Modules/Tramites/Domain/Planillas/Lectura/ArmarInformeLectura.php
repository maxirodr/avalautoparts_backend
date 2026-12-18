<?php

declare(strict_types=1);

namespace App\Modules\Tramites\Domain\Planillas\Lectura;

use App\Modules\Tramites\Domain\Catalogo\CorrespondenciaCatalogo;
use App\Modules\Tramites\Domain\Catalogo\DescripcionPieza;
use App\Modules\Tramites\Domain\Catalogo\IndiceCatalogo;
use App\Modules\Tramites\Domain\Catalogo\ResultadoCorrespondencia;
use App\Modules\Tramites\Domain\Planillas\PlanillaLeida;
use App\Shared\Obleas\FormatoObleaDesconocido;
use App\Shared\Obleas\NumeroOblea;

/**
 * Reglas de la lectura que no dependen de otros módulos (ADR-009 §4 "Validar": formato, bloque,
 * repetidas dentro de la planilla y catálogo). Las que miran el caso, el stock de obleas y la
 * unicidad contra la base se suman al aplicar.
 */
final class ArmarInformeLectura
{
    public function armar(PlanillaLeida $planilla, IndiceCatalogo $catalogo): InformeLectura
    {
        $numeros = [];
        foreach ($planilla->renglones as $i => $renglon) {
            $numeros[$i] = $this->parsear($renglon->numeroOriginal);
        }

        $repetidas = $this->identidadesRepetidas($numeros);
        $renglones = [];

        foreach ($planilla->renglones as $i => $renglon) {
            $numero = $numeros[$i];
            $descripcion = new DescripcionPieza($renglon->descripcionOriginal);
            $correspondencia = trim($renglon->descripcionOriginal) === ''
                ? CorrespondenciaCatalogo::sinCorrespondencia()
                : $catalogo->buscar($descripcion);

            $motivos = [];
            if ($numero === null) {
                $motivos[] = MotivoRenglon::NumeroInvalido;
            } elseif ($numero->formato()->clave() !== $planilla->tipo->formatoDeOblea()) {
                $motivos[] = MotivoRenglon::FormatoInesperado;
            }
            if ($numero !== null && in_array($numero->identidad(), $repetidas, true)) {
                $motivos[] = MotivoRenglon::ObleaRepetida;
            }
            array_push($motivos, ...$this->motivosDelCatalogo($renglon->descripcionOriginal, $correspondencia));

            $renglones[] = new RenglonInforme($i + 1, $renglon, $numero, $descripcion, $correspondencia, $motivos);
        }

        return new InformeLectura($planilla, $renglones, $this->avisos($planilla, $numeros));
    }

    private function parsear(string $numeroOriginal): ?NumeroOblea
    {
        try {
            return NumeroOblea::parse($numeroOriginal);
        } catch (FormatoObleaDesconocido) {
            return null;
        }
    }

    /**
     * @param  array<int, NumeroOblea|null>  $numeros
     * @return list<string>
     */
    private function identidadesRepetidas(array $numeros): array
    {
        $cuenta = array_count_values(array_map(
            static fn (NumeroOblea $numero): string => $numero->identidad(),
            array_filter($numeros),
        ));

        return array_map('strval', array_keys(array_filter($cuenta, static fn (int $veces): bool => $veces > 1)));
    }

    /** @return list<MotivoRenglon> */
    private function motivosDelCatalogo(string $descripcionOriginal, CorrespondenciaCatalogo $correspondencia): array
    {
        if (trim($descripcionOriginal) === '') {
            return [MotivoRenglon::SinDescripcion];
        }

        return match ($correspondencia->resultado) {
            ResultadoCorrespondencia::Encontrada => $correspondencia->pieza?->activa === true ? [] : [MotivoRenglon::PiezaNoPedida],
            ResultadoCorrespondencia::Ambigua => [MotivoRenglon::DescripcionAmbigua],
            ResultadoCorrespondencia::CaracterIlegible => [MotivoRenglon::CaracterIlegible],
            ResultadoCorrespondencia::SinCorrespondencia => [MotivoRenglon::DescripcionSinCorrespondencia],
        };
    }

    /**
     * @param  array<int, NumeroOblea|null>  $numeros
     * @return list<AvisoLectura>
     */
    private function avisos(PlanillaLeida $planilla, array $numeros): array
    {
        $avisos = [];

        if ($planilla->renglones === []) {
            $avisos[] = AvisoLectura::SinRenglones;
        } elseif (! $this->formanBloqueContiguo(array_values(array_filter($numeros)))) {
            $avisos[] = AvisoLectura::BloqueNoContiguo;
        }

        if ($planilla->textoSinUbicar !== []) {
            $avisos[] = AvisoLectura::TextoSinUbicar;
        }

        return $avisos;
    }

    /**
     * Mismo prefijo de letras y números consecutivos, sin repetidos (el orden impreso no importa:
     * no es el orden de asignación).
     *
     * @param  list<NumeroOblea>  $numeros
     */
    private function formanBloqueContiguo(array $numeros): bool
    {
        if ($numeros === []) {
            return false;
        }

        $prefijos = [];
        $valores = [];
        foreach ($numeros as $numero) {
            preg_match('/^([A-Z]*)(\d+)$/', $numero->valor(), $partes);
            $prefijos[$partes[1] ?? ''] = true;
            $valores[] = (int) ($partes[2] ?? 0);
        }

        return count($prefijos) === 1
            && count(array_unique($valores)) === count($valores)
            && max($valores) - min($valores) + 1 === count($valores);
    }
}
