<?php

declare(strict_types=1);

namespace App\Modules\Casos\Http\Resources;

use App\Modules\Casos\Domain\Models\Tramitador;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Tramitador */
final class TramitadorResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'uuid' => $this->uuid,
            'nombre' => $this->nombre,
            'email' => $this->email,
            'telefono' => $this->telefono,
            'activo' => $this->activo,
        ];
    }
}
