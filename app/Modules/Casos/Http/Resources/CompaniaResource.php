<?php

declare(strict_types=1);

namespace App\Modules\Casos\Http\Resources;

use App\Modules\Casos\Domain\Models\Compania;
use App\Modules\Casos\Domain\Models\Tramitador;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Compania */
final class CompaniaResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            // El `id` lo pide la configuración de avisos por compañía (`avisos/companias/{id}`).
            'id' => $this->id,
            'uuid' => $this->uuid,
            'razon_social' => $this->razon_social,
            'cuit' => $this->cuit,
            'emails' => $this->emails,
            'telefono' => $this->telefono,
            'direccion' => $this->direccion,
            'costo_04c' => $this->costo_04c?->value,
            'activo' => $this->activo,
            'tramitadores' => $this->whenLoaded('tramitadores', fn (): array => $this->tramitadores
                ->map(static fn (Tramitador $t): array => (new TramitadorResource($t))->resolve($request))->all()),
        ];
    }
}
