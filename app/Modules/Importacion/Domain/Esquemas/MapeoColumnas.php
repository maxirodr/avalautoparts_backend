<?php

declare(strict_types=1);

namespace App\Modules\Importacion\Domain\Esquemas;

use App\Modules\Importacion\Domain\Exceptions\ImportacionException;
use App\Modules\Importacion\Domain\Planilla\FilaPlanilla;

/** Cruza los encabezados de la planilla con las columnas del esquema. */
final readonly class MapeoColumnas
{
    /** @param  array<string, string>  $encabezadoPorClave */
    private function __construct(private array $encabezadoPorClave) {}

    /**
     * @param  list<string>  $encabezados
     *
     * @throws ImportacionException si falta alguna columna obligatoria
     */
    public static function resolver(EsquemaImportacion $esquema, array $encabezados): self
    {
        $mapeo = [];
        $faltantes = [];

        foreach ($esquema->columnas() as $columna) {
            foreach ($encabezados as $encabezado) {
                if ($columna->acepta($encabezado)) {
                    $mapeo[$columna->clave] = $encabezado;

                    continue 2;
                }
            }

            if ($columna->requerida) {
                $faltantes[] = $columna->clave;
            }
        }

        if ($faltantes !== []) {
            throw ImportacionException::columnasFaltantes($faltantes);
        }

        return new self($mapeo);
    }

    /** @return array<string, string> */
    public function valores(FilaPlanilla $fila): array
    {
        $valores = [];

        foreach ($this->encabezadoPorClave as $clave => $encabezado) {
            $valores[$clave] = $fila->celdas[$encabezado] ?? '';
        }

        return $valores;
    }
}
