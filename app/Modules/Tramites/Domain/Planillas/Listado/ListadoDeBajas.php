<?php

declare(strict_types=1);

namespace App\Modules\Tramites\Domain\Planillas\Listado;

use Carbon\CarbonImmutable;

/**
 * El listado diario de bajas concluidas (§6.3). El formato lo confirma el cliente (§8): mientras tanto no depende del
 * orden de las columnas. En cada renglón busca un dominio, y la fecha en la columna que se llama "fin", "conclusión"
 * o "baja"; si ninguna se llama así, sirve la única fecha del renglón. Con más de una, no elige: lo deja sin fecha.
 */
final class ListadoDeBajas
{
    /** Los formatos de dominio vigentes: ABC123, AB123CD, y los de moto y tráiler. */
    private const string DOMINIO = '/^(?:[A-Z]{3}\d{3}|[A-Z]{2}\d{3}[A-Z]{2}|\d{3}[A-Z]{3}|[A-Z]\d{3}[A-Z]{3})$/';

    private const string COLUMNA_FIN = '/\b(FIN|CONCLU\w*|BAJA)\b/u';

    /**
     * @param  list<list<string>>  $filas
     * @return list<BajaConcluida>
     */
    public function leer(array $filas): array
    {
        $bajas = [];
        $columnaFin = null;

        foreach ($filas as $i => $celdas) {
            $dominio = $this->dominio($celdas);
            if ($dominio === null) {
                $columnaFin ??= $this->columnaFin($celdas);

                continue;
            }

            $bajas[] = new BajaConcluida($i + 1, $dominio, $this->fecha($celdas, $columnaFin));
        }

        return $bajas;
    }

    /** @param  list<string>  $celdas */
    private function dominio(array $celdas): ?string
    {
        foreach ($celdas as $celda) {
            $limpia = (string) preg_replace('/[\s\-.]+/', '', mb_strtoupper($celda));
            if (preg_match(self::DOMINIO, $limpia) === 1) {
                return $limpia;
            }
        }

        return null;
    }

    /** @param  list<string>  $celdas */
    private function columnaFin(array $celdas): ?int
    {
        foreach ($celdas as $i => $celda) {
            $titulo = mb_strtoupper($celda);
            if (str_contains($titulo, 'FECHA') && preg_match(self::COLUMNA_FIN, $titulo) === 1) {
                return $i;
            }
        }

        return null;
    }

    /** @param  list<string>  $celdas */
    private function fecha(array $celdas, ?int $columnaFin): ?CarbonImmutable
    {
        if ($columnaFin !== null) {
            return $this->comoFecha($celdas[$columnaFin] ?? '');
        }

        $fechas = array_values(array_filter(array_map($this->comoFecha(...), $celdas)));

        return count($fechas) === 1 ? $fechas[0] : null;
    }

    private function comoFecha(string $celda): ?CarbonImmutable
    {
        $celda = trim($celda);
        [$anio, $mes, $dia] = match (true) {
            preg_match('/^(\d{4})-(\d{2})-(\d{2})(?:[ T].*)?$/', $celda, $p) === 1 => [(int) $p[1], (int) $p[2], (int) $p[3]],
            preg_match('/^(\d{1,2})[\/\-.](\d{1,2})[\/\-.](\d{4})(?: .*)?$/', $celda, $p) === 1 => [(int) $p[3], (int) $p[2], (int) $p[1]],
            default => [0, 0, 0],
        };

        return checkdate($mes, $dia, $anio) ? CarbonImmutable::parse(sprintf('%04d-%02d-%02d', $anio, $mes, $dia)) : null;
    }
}
