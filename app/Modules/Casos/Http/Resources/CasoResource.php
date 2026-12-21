<?php

declare(strict_types=1);

namespace App\Modules\Casos\Http\Resources;

use App\Modules\Casos\Application\Actions\PedirAnulacionAction;
use App\Modules\Casos\Application\Services\PapelesDelCaso;
use App\Modules\Casos\Application\Services\PosicionDelCaso;
use App\Modules\Casos\Contracts\CasosPermiso;
use App\Modules\Casos\Domain\Models\Caso;
use App\Modules\Casos\Domain\Models\CasoEstadoHistorial;
use App\Modules\Casos\Domain\Models\FormularioBaja;
use App\Modules\Casos\Domain\Models\PiezaPedida;
use App\Modules\Identidad\Contracts\Autorizaciones;
use App\Shared\Etiquetas\EtiquetasEstado;
use App\Shared\Http\Resources\CamposConPermiso;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * La ficha completa (§6.1).
 *
 * @mixin Caso
 */
final class CasoResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        $etiquetas = app(EtiquetasEstado::class);

        return [
            'uuid' => $this->uuid,
            'rp' => $this->rp,
            'tipo_caso' => $this->tipo_caso === null ? null : ['valor' => $this->tipo_caso->value, 'etiqueta' => $this->tipo_caso->etiqueta()],
            'variante_08' => $this->variante_08 === null ? null : ['valor' => $this->variante_08->value, 'etiqueta' => $this->variante_08->etiqueta()],
            'estado' => $etiquetas->de($this->estado),
            'estado_desde' => $this->estado_desde_at->toIso8601String(),
            'fecha_alta' => $this->fecha_alta?->toDateString(),
            'clasificacion_normativa' => ['valor' => $this->clasificacion_normativa, 'etiqueta' => 'Artículo 20 BIS'],
            'numero_siniestro' => $this->numero_siniestro,
            'compania' => $this->compania === null ? null : ['uuid' => $this->compania->uuid, 'razon_social' => $this->compania->razon_social],
            'tramitador' => $this->tramitador === null ? null : [
                'uuid' => $this->tramitador->uuid, 'nombre' => $this->tramitador->nombre, 'email' => $this->tramitador->email,
            ],
            'vehiculo' => $this->fichaDelVehiculo(),
            'formularios' => $this->formularios->map(static fn (FormularioBaja $f): array => [
                'parte' => $f->parte->value,
                'parte_etiqueta' => $f->parte->etiqueta(),
                'numero_formulario' => $f->numero_formulario,
                'numero_control' => $f->numero_control,
                'numero_certificado_baja' => $f->numero_certificado_baja,
                'numero_tramite' => $f->numero_tramite,
                'fecha' => $f->fecha?->toDateString(),
            ])->all(),
            'piezas_pedidas' => $this->piezasPedidas->map(static fn (PiezaPedida $p): array => [
                'pieza' => $p->pieza_catalogo_uuid, 'recuperable' => $p->recuperable,
            ])->all(),
            'retiro' => [
                'provincia' => $this->retiroProvincia === null ? null : ['id' => $this->retiroProvincia->id, 'nombre' => $this->retiroProvincia->nombre],
                'localidad' => $this->retiro_localidad,
                'datos' => $this->datos_retiro,
            ],
            'comentario' => $this->comentario,
            'complicado' => $this->complicado,
            'complicado_motivo' => $this->complicado ? $this->complicado_motivo : null,
            'anulacion' => $this->anulacion(),
            'documentos' => DocumentoResource::collection($this->documentos)->resolve($request),
            'documentos_faltantes' => app(PapelesDelCaso::class)->faltantes($this->resource),
            'fotos' => FotoResource::collection($this->fotos)->resolve($request),
            'movimientos' => HitoResource::collection($this->hitos)->resolve($request),
            'posicion' => PosicionDelCaso::de($this->resource),
            'traslados' => TrasladoResource::collection($this->traslados)->resolve($request),
            'historial_estados' => $this->historialEstados->map(static fn (CasoEstadoHistorial $h): array => [
                'estado' => $etiquetas->de($h->estado_hacia),
                'motivo' => $h->motivo,
                'fecha' => $h->created_at->toIso8601String(),
                'por' => $h->registradoPor?->name,
            ])->all(),
            'costo' => CamposConPermiso::siPuede($request, CasosPermiso::VerCostos, fn (): ?int => $this->costo),
            'estado_pago' => CamposConPermiso::siPuede($request, CasosPermiso::VerCostos, fn (): array => $etiquetas->de($this->estado_pago)),
        ];
    }

    /**
     * `pedido`: el uuid de la autorización que espera a un superior; se resuelve en Identidad.
     *
     * @return array<string, mixed>|null
     */
    private function anulacion(): ?array
    {
        if ($this->anulado_at !== null) {
            return ['pedido' => null, 'motivo' => $this->anulado_motivo, 'anulado_at' => $this->anulado_at->toIso8601String()];
        }

        $pedido = app(Autorizaciones::class)->pendienteDe(PedirAnulacionAction::TIPO, PedirAnulacionAction::SUJETO, $this->id);

        return $pedido === null ? null : ['pedido' => $pedido, 'motivo' => null, 'anulado_at' => null];
    }

    /** @return array<string, mixed>|null */
    private function fichaDelVehiculo(): ?array
    {
        $v = $this->vehiculo;

        return $v === null ? null : [
            'dominio' => $v->dominio,
            'marca' => $v->marca === null ? null : ['id' => $v->marca->id, 'nombre' => $v->marca->nombre],
            'modelo' => $v->modelo === null ? null : ['id' => $v->modelo->id, 'nombre' => $v->modelo->nombre],
            'submodelo' => $v->submodelo,
            'anio' => $v->anio,
            'tipo_vehiculo' => $v->tipo_vehiculo?->value,
            'combustible' => $v->combustible === null ? null : ['id' => $v->combustible->id, 'nombre' => $v->combustible->nombre],
            'tiene_gnc' => $v->tiene_gnc,
            'color' => $v->color === null ? null : ['id' => $v->color->id, 'nombre' => $v->color->nombre],
            'marca_motor' => $v->marca_motor,
            'numero_motor' => $v->numero_motor,
            'marca_chasis' => $v->marca_chasis,
            'numero_chasis' => $v->numero_chasis,
        ];
    }
}
