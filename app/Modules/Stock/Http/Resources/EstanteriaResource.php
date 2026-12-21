<?php

declare(strict_types=1);

namespace App\Modules\Stock\Http\Resources;

use App\Modules\Stock\Domain\Models\Estanteria;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Estanteria */
final class EstanteriaResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'uuid' => $this->uuid,
            'nombre' => $this->nombre,
            'tipo' => $this->tipo->value,
            'capacidad' => $this->capacidad,
            'activo' => $this->activo,
        ];
    }
}
