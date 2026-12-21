<?php

declare(strict_types=1);

namespace App\Modules\Casos\Application\Services;

use App\Modules\Casos\Domain\Models\Caso;
use App\Modules\Casos\Domain\Models\DocumentoCaso;
use App\Modules\Casos\Domain\Models\TipoDocumento;
use App\Modules\Casos\Domain\Rules\DocumentosFaltantes;

/** "El sistema muestra cuáles faltan" (§6.1), con el nombre de cada documento. Una sola lectura de la lista por request. */
final class PapelesDelCaso
{
    /** @var array<string, TipoDocumento>|null */
    private ?array $tipos = null;

    /**
     * El caso viene con `documentos.tipoDocumento` y `compania` cargados.
     *
     * @return list<array{codigo: string, nombre: string}>
     */
    public function faltantes(Caso $caso): array
    {
        $tipos = $this->tipos();
        $faltan = DocumentosFaltantes::de(
            array_map(static fn (TipoDocumento $t): array => $t->requerido_para, $tipos),
            $caso->tipo_caso,
            $caso->compania?->costo_04c,
            [
                ...array_values($caso->documentos->map(static fn (DocumentoCaso $d): string => $d->tipoDocumento->codigo)->all()),
                ...($caso->facturas->isEmpty() ? [] : [DocumentosFaltantes::FACTURA_PROVEEDOR]),
            ],
        );

        return array_map(static fn (string $codigo): array => ['codigo' => $codigo, 'nombre' => $tipos[$codigo]->nombre], $faltan);
    }

    /** @return array<string, TipoDocumento> */
    private function tipos(): array
    {
        return $this->tipos ??= TipoDocumento::query()->where('activo', true)->orderBy('orden')->get()->keyBy('codigo')->all();
    }
}
