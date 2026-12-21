<?php

declare(strict_types=1);

namespace App\Modules\Casos\Http\Resources;

use App\Modules\Casos\Domain\Models\TramoTraslado;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Los lugares van por uuid: el nombre sale del catálogo de ubicaciones de Predio.
 *
 * @mixin TramoTraslado
 */
final class TramoResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'uuid' => $this->uuid,
            'orden' => $this->orden,
            'origen' => $this->origen_ubicacion_uuid,
            'destino' => $this->destino_ubicacion_uuid,
            'batea' => $this->batea === null ? null : ['uuid' => $this->batea->uuid, 'numero' => $this->batea->numero],
            'grua_propia' => $this->grua_propia,
            'transporte' => $this->transporte === null ? null : ['uuid' => $this->transporte->uuid, 'razon_social' => $this->transporte->razon_social],
            'chofer' => $this->chofer,
            ...(VehiculoEnLogistica::veElCosto($request) ? ['costo' => $this->costo] : []),
            'comentario' => $this->comentario,
            'salida_at' => $this->salida_at?->toIso8601String(),
            'llegada_at' => $this->llegada_at?->toIso8601String(),
            'cancelado_at' => $this->cancelado_at?->toIso8601String(),
        ];
    }
}
