<?php

declare(strict_types=1);

namespace App\Modules\Casos\Http\Resources;

use App\Modules\Casos\Domain\Models\DocumentoCaso;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Cada documento con quién lo subió y cuándo (§6.1).
 *
 * @mixin DocumentoCaso
 */
final class DocumentoResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'uuid' => $this->uuid,
            'tipo' => ['codigo' => $this->tipoDocumento->codigo, 'nombre' => $this->tipoDocumento->nombre],
            'nombre' => $this->archivo->nombre_original,
            'mime' => $this->archivo->mime,
            'bytes' => $this->archivo->bytes,
            'observacion' => $this->observacion,
            'url' => route('archivos.show', $this->archivo->uuid, absolute: false),
            'subido_por' => $this->subidoPor?->name,
            'subido_at' => $this->created_at->toIso8601String(),
        ];
    }
}
