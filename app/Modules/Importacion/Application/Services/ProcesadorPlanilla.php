<?php

declare(strict_types=1);

namespace App\Modules\Importacion\Application\Services;

use App\Modules\Importacion\Application\Data\FilaProcesada;
use App\Modules\Importacion\Domain\Esquemas\EsquemaConFecha;
use App\Modules\Importacion\Domain\Esquemas\EsquemaImportacion;
use App\Modules\Importacion\Domain\Esquemas\MapeoColumnas;
use App\Modules\Importacion\Domain\Esquemas\Motivo;
use App\Modules\Importacion\Domain\Planilla\PlanillaLeida;
use Generator;

/**
 * Lee → valida → marca duplicados, fila por fila y sin escribir nada. Lo comparten el ensayo y la
 * corrida real, así el ensayo da exactamente lo que va a dar la corrida.
 *
 * Dos pasadas por streaming: la primera junta las claves que no se pueden repetir; la segunda
 * entrega cada fila con todos sus motivos (incluido "duplicada").
 */
final class ProcesadorPlanilla
{
    private const int FILAS_CITADAS_POR_DUPLICADO = 10;

    /** @return Generator<int, FilaProcesada> */
    public function procesar(PlanillaLeida $planilla, EsquemaImportacion $esquema, ?string $desde = null): Generator
    {
        $mapeo = MapeoColumnas::resolver($esquema, $planilla->encabezados);
        $filasPorClave = $this->filasPorClave($planilla, $esquema, $mapeo);

        foreach ($planilla->filas() as $fila) {
            $resultado = $esquema->validar($mapeo->valores($fila));
            $motivos = $resultado->motivos;

            foreach ($esquema->clavesDuplicado($resultado->normalizados) as $columna => $clave) {
                $filas = $filasPorClave[$columna][$clave] ?? [];

                if (count($filas) > 1) {
                    $otras = array_values(array_diff($filas, [$fila->numero]));
                    $motivos[] = Motivo::duplicada($columna, array_slice($otras, 0, self::FILAS_CITADAS_POR_DUPLICADO));
                }
            }

            yield new FilaProcesada($fila->numero, $fila->celdas, $resultado->normalizados, $motivos, $this->fueraDelPeriodo($esquema, $resultado->normalizados, $motivos, $desde));
        }
    }

    /**
     * Una fila válida con fecha anterior a la pedida no se trae: queda omitida (no es un error).
     *
     * @param  array<string, scalar|list<string>|null>  $normalizados
     * @param  list<Motivo>  $motivos
     */
    private function fueraDelPeriodo(EsquemaImportacion $esquema, array $normalizados, array $motivos, ?string $desde): bool
    {
        if ($desde === null || $motivos !== [] || ! $esquema instanceof EsquemaConFecha) {
            return false;
        }

        $fecha = $esquema->fechaDeLaFila($normalizados);

        return $fecha !== null && $fecha < $desde;
    }

    /** @return array<string, array<string, list<int>>> columna → clave → números de fila */
    private function filasPorClave(PlanillaLeida $planilla, EsquemaImportacion $esquema, MapeoColumnas $mapeo): array
    {
        $filasPorClave = [];

        foreach ($planilla->filas() as $fila) {
            $normalizados = $esquema->validar($mapeo->valores($fila))->normalizados;

            foreach ($esquema->clavesDuplicado($normalizados) as $columna => $clave) {
                $filasPorClave[$columna][$clave][] = $fila->numero;
            }
        }

        return $filasPorClave;
    }
}
