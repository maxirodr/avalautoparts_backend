<?php

declare(strict_types=1);

namespace App\Modules\Casos\Http\Resources;

use App\Modules\Casos\Domain\Models\HitoCaso;
use App\Shared\Etiquetas\EtiquetasEstado;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin HitoCaso */
final class HitoResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'uuid' => $this->uuid,
            'tipo' => app(EtiquetasEstado::class)->de($this->tipo),
            'fecha' => $this->ocurrido_at->toIso8601String(),
            'comentario' => $this->comentario,
            'por' => $this->registradoPor?->name,
            'registrado_at' => $this->created_at->toIso8601String(),
        ];
    }
}
