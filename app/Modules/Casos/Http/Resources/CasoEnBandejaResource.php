<?php

declare(strict_types=1);

namespace App\Modules\Casos\Http\Resources;

use App\Modules\Casos\Application\Services\ColumnasDeOtrosModulos;
use App\Modules\Casos\Application\Services\PapelesDelCaso;
use App\Modules\Casos\Contracts\CasosPermiso;
use App\Modules\Casos\Domain\Enums\TipoHito;
use App\Modules\Casos\Domain\Models\Caso;
use App\Shared\Etiquetas\EtiquetasEstado;
use App\Shared\Http\Resources\CamposConPermiso;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Caso */
final class CasoEnBandejaResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        $etiquetas = app(EtiquetasEstado::class);
        $hito = $this->ultimo_hito === null ? null : TipoHito::from($this->ultimo_hito);
        $vehiculo = $this->vehiculo;

        return [
            'uuid' => $this->uuid,
            'rp' => $this->rp,
            'tipo_caso' => $this->tipo_caso === null ? null : ['valor' => $this->tipo_caso->value, 'etiqueta' => $this->tipo_caso->etiqueta()],
            'variante_08' => $this->variante_08 === null ? null : ['valor' => $this->variante_08->value, 'etiqueta' => $this->variante_08->etiqueta()],
            'estado' => $etiquetas->de($this->estado),
            'estado_desde' => $this->estado_desde_at->toIso8601String(),
            'fecha_alta' => $this->fecha_alta?->toDateString(),
            'ultimo_movimiento' => $hito === null ? null : [...$etiquetas->de($hito), 'fecha' => $this->ultimo_hito_at?->toIso8601String()],
            'vehiculo' => [
                'dominio' => $vehiculo?->dominio,
                'marca' => $vehiculo?->marca?->nombre,
                'modelo' => $vehiculo?->modelo?->nombre,
                'submodelo' => $vehiculo?->submodelo,
                'anio' => $vehiculo?->anio,
            ],
            'numero_siniestro' => $this->numero_siniestro,
            'compania' => $this->compania === null ? null : ['uuid' => $this->compania->uuid, 'razon_social' => $this->compania->razon_social],
            'tramitador' => $this->tramitador === null ? null : ['uuid' => $this->tramitador->uuid, 'nombre' => $this->tramitador->nombre],
            ...app(ColumnasDeOtrosModulos::class)->de($this->resource),
            'complicado' => $this->complicado,
            'documentos_faltantes' => app(PapelesDelCaso::class)->faltantes($this->resource),
            'estado_pago' => CamposConPermiso::siPuede($request, CasosPermiso::VerCostos, fn (): array => $etiquetas->de($this->estado_pago)),
        ];
    }
}
