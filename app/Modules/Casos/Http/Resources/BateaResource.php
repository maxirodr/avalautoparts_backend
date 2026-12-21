<?php

declare(strict_types=1);

namespace App\Modules\Casos\Http\Resources;

use App\Modules\Casos\Domain\Models\Batea;
use App\Modules\Casos\Domain\Models\TramoTraslado;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * La batea con el contenido del remito para el talonario legal y los datos para el COT (§6.1): unidades, patentes y
 * el costo de cada una. No es un remito electrónico (§9).
 *
 * @mixin Batea
 */
final class BateaResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        $veElCosto = VehiculoEnLogistica::veElCosto($request);

        return [
            'uuid' => $this->uuid,
            'numero' => $this->numero,
            'estado' => match (true) {
                $this->cancelado_at !== null => 'cancelada',
                $this->llegada_at !== null => 'terminada',
                $this->salida_at !== null => 'en_viaje',
                default => 'armada',
            },
            'origen' => $this->origen_ubicacion_uuid,
            'destino' => $this->destino_ubicacion_uuid,
            'transporte' => [
                'uuid' => $this->transporte->uuid, 'razon_social' => $this->transporte->razon_social,
                'cuit' => $this->transporte->cuit, 'propio' => $this->transporte->propio,
            ],
            'chofer' => $this->chofer,
            ...($veElCosto ? ['costo_total' => $this->costo_total] : []),
            'comentario' => $this->comentario,
            'remito_talonario' => $this->remito_talonario,
            'cot' => $this->cot,
            'responsable' => $this->responsable?->name,
            'armada_at' => $this->created_at->toIso8601String(),
            'salida_at' => $this->salida_at?->toIso8601String(),
            'llegada_at' => $this->llegada_at?->toIso8601String(),
            'unidades' => $this->tramos->map(static fn (TramoTraslado $t): array => [
                ...VehiculoEnLogistica::de($t->traslado->caso),
                'numero_orden' => $t->traslado->numero_orden,
                ...($veElCosto ? ['costo' => $t->costo] : []),
            ])->all(),
        ];
    }
}
