<?php

declare(strict_types=1);

namespace App\Modules\Importacion\Http\Resources;

use App\Modules\Importacion\Domain\Models\Importacion;
use App\Modules\Predio\Contracts\Ubicaciones;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Importacion */
final class CorridaResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'uuid' => $this->uuid,
            'tipo' => $this->tipo->value,
            'tipo_nombre' => $this->tipo->nombre(),
            'archivo' => $this->archivo_nombre,
            'hoja' => $this->hoja,
            'lugar' => $this->ubicacion_id === null ? null : app(Ubicaciones::class)->porId($this->ubicacion_id)?->nombre,
            'desde' => $this->desde?->format('Y-m-d'),
            'estado' => $this->estado->value,
            'se_puede_confirmar' => $this->estado->admiteAplicar() && $this->filas_ok > 0,
            'filas' => [
                'total' => $this->filas_total,
                'validas' => $this->filas_ok,
                'rechazadas' => $this->filas_error,
                'salteadas' => $this->filas_omitidas,
                'con_aviso' => $this->filas_con_aviso,
            ],
            'subida_at' => $this->created_at?->toIso8601String(),
            'aplicada_at' => $this->aplicada_at?->toIso8601String(),
        ];
    }
}
