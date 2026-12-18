<?php

declare(strict_types=1);

namespace App\Modules\Predio\Http\Resources;

use App\Modules\Predio\Domain\Models\Sector;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Sector */
final class SectorResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'uuid' => $this->uuid,
            'numero' => $this->numero,
            'nombre' => $this->nombre,
            'es_provisorio' => $this->es_provisorio,
            'tope' => $this->tope,
            'activo' => $this->activo,
        ];
    }
}
