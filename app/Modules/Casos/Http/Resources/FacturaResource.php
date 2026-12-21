<?php

declare(strict_types=1);

namespace App\Modules\Casos\Http\Resources;

use App\Modules\Casos\Domain\Models\Caso;
use App\Modules\Casos\Domain\Models\FacturaProveedor;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin FacturaProveedor */
final class FacturaResource extends JsonResource
{
    public const array CARGA = ['compania', 'archivo', 'casos.vehiculo', 'ordenes'];

    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'uuid' => $this->uuid,
            'compania' => $this->compania === null ? null : ['uuid' => $this->compania->uuid, 'razon_social' => $this->compania->razon_social],
            'emisor' => $this->compania === null ? $this->emisor_razon_social : $this->compania->razon_social,
            'tipo_comprobante' => $this->tipo_comprobante,
            'numero' => $this->numero,
            'fecha' => $this->fecha->toDateString(),
            'importe_total' => $this->importe_total,
            'saldo' => $this->saldo(),
            'pagada' => $this->saldo() === 0,
            'sin_detalle' => $this->sin_detalle,
            'url' => $this->archivo === null ? null : route('archivos.show', $this->archivo->uuid, false),
            'vehiculos' => $this->relationLoaded('casos') ? $this->casos->map(static fn (Caso $c): array => [
                'uuid' => $c->uuid,
                'rp' => $c->rp,
                'dominio' => $c->vehiculo?->dominio,
                'importe' => $c->getRelationValue('pivot')->importe_asignado,
            ])->all() : [],
        ];
    }
}
