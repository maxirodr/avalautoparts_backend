<?php

declare(strict_types=1);

namespace App\Modules\Casos\Http\Resources;

use App\Modules\Casos\Domain\Models\Traslado;
use App\Shared\Etiquetas\EtiquetasEstado;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * La orden de traslado con sus tramos (§6.1): trae todo lo que se imprime.
 *
 * @mixin Traslado
 */
final class TrasladoResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'uuid' => $this->uuid,
            'numero_orden' => $this->numero_orden,
            'estado' => app(EtiquetasEstado::class)->de($this->estado),
            'origen' => $this->origen_ubicacion_uuid,
            'destino' => $this->destino_ubicacion_uuid,
            'emitida_at' => $this->emitida_at->toIso8601String(),
            'comentario' => $this->comentario,
            'responsable' => $this->responsable?->name,
            'vehiculo' => $this->relationLoaded('caso') ? VehiculoEnLogistica::de($this->caso) : null,
            'tramos' => TramoResource::collection($this->tramos)->resolve($request),
        ];
    }
}
