<?php

declare(strict_types=1);

namespace App\Modules\Importacion\Http\Resources;

use App\Modules\Importacion\Domain\Models\ImportacionFila;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Una fila de la vista previa: lo que trajo la planilla y qué pasó con ella.
 *
 * @mixin ImportacionFila
 */
final class FilaResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'numero' => $this->numero_fila,
            'estado' => $this->estado->value,
            'celdas' => $this->datos,
            'errores' => $this->errores ?? [],
            'avisos' => $this->avisos ?? [],
        ];
    }
}
