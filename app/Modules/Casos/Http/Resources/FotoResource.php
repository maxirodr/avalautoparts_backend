<?php

declare(strict_types=1);

namespace App\Modules\Casos\Http\Resources;

use App\Modules\Casos\Domain\Models\FotoCaso;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin FotoCaso */
final class FotoResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'uuid' => $this->uuid,
            'orden' => $this->orden,
            'origen' => $this->origen->value,
            'ancho' => $this->archivo->ancho,
            'alto' => $this->archivo->alto,
            'url' => route('archivos.show', $this->archivo->uuid, absolute: false),
            'url_miniatura' => route('archivos.thumb', $this->archivo->uuid, absolute: false),
            // Mientras esté guardada, se puede volver a encuadrar.
            'url_original' => $this->archivoOriginal === null ? null : route('archivos.show', $this->archivoOriginal->uuid, absolute: false),
            'created_at' => $this->created_at->toIso8601String(),
        ];
    }
}
