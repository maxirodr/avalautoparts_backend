<?php

declare(strict_types=1);

namespace App\Modules\Importacion\Application\Queries;

use App\Modules\Importacion\Application\Data\AcumuladorInforme;
use App\Modules\Importacion\Application\Data\InformeImportacion;
use App\Modules\Importacion\Domain\Enums\EstadoFila;
use App\Modules\Importacion\Domain\Esquemas\Motivo;
use App\Modules\Importacion\Domain\Exceptions\ImportacionException;
use App\Modules\Importacion\Domain\Models\Importacion;
use App\Modules\Importacion\Domain\Models\ImportacionFila;

/** El informe de una corrida registrada: leídas, cargadas y rechazadas por motivo. */
final class InformeImportacionQuery
{
    public function execute(string $importacionUuid): InformeImportacion
    {
        $importacion = self::importacion($importacionUuid);
        $acumulador = new AcumuladorInforme;

        $filas = ImportacionFila::query()
            ->where('importacion_id', $importacion->id)
            ->select(['id', 'numero_fila', 'estado', 'errores', 'avisos'])
            ->lazyById();

        foreach ($filas as $fila) {
            if ($fila->estado === EstadoFila::Omitida) {
                $acumulador->omitir();

                continue;
            }

            $acumulador->sumar($fila->numero_fila, self::motivos($fila), $fila->estado === EstadoFila::Aplicada);
            if ($fila->avisos !== null && $fila->avisos !== []) {
                $acumulador->avisar();
            }
        }

        return $acumulador->informe($importacion->tipo->value, $importacion->uuid, $importacion->estado->value);
    }

    /**
     * Las filas rechazadas, para el informe descargable.
     *
     * @return iterable<array{numero: int, motivos: list<Motivo>, celdas: array<string, string>}>
     */
    public function rechazos(string $importacionUuid): iterable
    {
        $importacion = self::importacion($importacionUuid);

        $filas = ImportacionFila::query()
            ->where('importacion_id', $importacion->id)
            ->where('estado', EstadoFila::Error->value)
            ->lazyById();

        foreach ($filas as $fila) {
            yield ['numero' => $fila->numero_fila, 'motivos' => self::motivos($fila), 'celdas' => $fila->datos];
        }
    }

    /** @return list<string> los encabezados de la planilla original, en su orden */
    public function encabezados(string $importacionUuid): array
    {
        $fila = ImportacionFila::query()->where('importacion_id', self::importacion($importacionUuid)->id)->orderBy('id')->first();

        return $fila === null ? [] : array_keys($fila->datos);
    }

    private static function importacion(string $uuid): Importacion
    {
        return Importacion::query()->where('uuid', $uuid)->first() ?? throw ImportacionException::inexistente($uuid);
    }

    /** @return list<Motivo> */
    private static function motivos(ImportacionFila $fila): array
    {
        return array_map(Motivo::fromArray(...), $fila->errores ?? []);
    }
}
