<?php

declare(strict_types=1);

namespace App\Modules\Casos\Http\Resources;

use App\Modules\Casos\Domain\Models\Caso;
use App\Modules\Casos\Domain\Models\FacturaProveedor;
use App\Modules\Casos\Domain\Models\OrdenPago;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin OrdenPago */
final class OrdenPagoResource extends JsonResource
{
    public const array CARGA = ['compania', 'archivo', 'facturas.casos.vehiculo'];

    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'uuid' => $this->uuid,
            'numero' => $this->numero,
            'compania' => $this->compania === null ? null : ['uuid' => $this->compania->uuid, 'razon_social' => $this->compania->razon_social],
            'fecha' => $this->fecha->toDateString(),
            'importe_total' => $this->importe_total,
            'medio' => $this->medio,
            'url' => $this->archivo === null ? null : route('archivos.show', $this->archivo->uuid, false),
            'facturas' => $this->facturas->map(static fn (FacturaProveedor $f): array => [
                'uuid' => $f->uuid,
                'tipo_comprobante' => $f->tipo_comprobante,
                'numero' => $f->numero,
                'importe' => (int) $f->getRelationValue('pivot')->importe_imputado,
                'vehiculos' => $f->casos->map(static fn (Caso $c): array => ['uuid' => $c->uuid, 'rp' => $c->rp, 'dominio' => $c->vehiculo?->dominio])->all(),
            ])->all(),
        ];
    }
}
