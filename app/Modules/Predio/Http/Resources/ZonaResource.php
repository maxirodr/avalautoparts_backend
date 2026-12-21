<?php

declare(strict_types=1);

namespace App\Modules\Predio\Http\Resources;

use App\Modules\Predio\Domain\Models\Zona;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Zona */
final class ZonaResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'uuid' => $this->uuid,
            'letra' => $this->letra,
            'nombre' => $this->nombre,
            'tope' => $this->tope,
            'activo' => $this->activo,
            'orden' => $this->orden,
            'sectores' => SectorResource::collection($this->whenLoaded('sectores')),
        ];
    }
}
