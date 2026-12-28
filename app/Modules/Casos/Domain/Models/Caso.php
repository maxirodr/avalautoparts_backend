<?php

declare(strict_types=1);

namespace App\Modules\Casos\Domain\Models;

use App\Modules\Casos\Domain\Enums\CasoEstado;
use App\Modules\Casos\Domain\Enums\EstadoPago;
use App\Modules\Casos\Domain\Enums\TipoCaso;
use App\Modules\Casos\Domain\Enums\Variante08;
use App\Modules\Casos\Domain\Exceptions\CasoNoSeBorra;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Carbon;

/**
 * El expediente del vehículo; lleva el RP (§6.1). No se borra nunca: la anulación es un estado que conserva el
 * RP (invariante 1). Las transiciones de estado las valida `CasoEstado`.
 *
 * @property int $id
 * @property string $uuid
 * @property int|null $rp
 * @property TipoCaso|null $tipo_caso
 * @property Variante08|null $variante_08
 * @property CasoEstado $estado
 * @property Carbon $estado_desde_at
 * @property Carbon|null $fecha_alta
 * @property int|null $compania_id
 * @property int|null $tramitador_id
 * @property string|null $numero_siniestro
 * @property string $clasificacion_normativa
 * @property int|null $costo
 * @property int|null $costo_usd
 * @property int|null $cotizacion_id
 * @property string|null $cotizacion_origen
 * @property Carbon|null $fecha_pago_unidad
 * @property EstadoPago $estado_pago
 * @property bool $complicado
 * @property Carbon|null $complicado_at
 * @property int|null $complicado_por
 * @property string|null $complicado_motivo
 * @property Carbon|null $anulado_at
 * @property int|null $anulado_por
 * @property string|null $anulado_motivo
 * @property int|null $anulado_autorizado_por
 * @property int|null $anulado_autorizacion_id
 * @property Carbon|null $historico_at
 * @property Carbon|null $vuelto_a_baja_at
 * @property int|null $updated_by
 * @property string|null $ultimo_hito
 * @property Carbon|null $ultimo_hito_at
 * @property int|null $retiro_provincia_id
 * @property string|null $retiro_localidad
 * @property string|null $datos_retiro
 * @property string|null $ubicacion_inicial_uuid
 * @property string|null $datos_envio
 * @property string|null $comentario
 * @property int|null $created_by
 * @property Carbon $created_at
 * @property-read Vehiculo|null $vehiculo
 * @property-read Compania|null $compania
 * @property-read Tramitador|null $tramitador
 * @property-read Provincia|null $retiroProvincia
 * @property-read Collection<int, Traslado> $traslados
 * @property-read Collection<int, TramoTraslado> $tramos
 * @property-read Collection<int, FacturaProveedor> $facturas
 * @property-read Collection<int, GastoCaso> $gastos
 * @property-read CotizacionDolar|null $cotizacion
 */
final class Caso extends Model
{
    use HasUuids;

    protected $table = 'casos';

    protected $guarded = ['id'];

    /** @return list<string> */
    public function uniqueIds(): array
    {
        return ['uuid'];
    }

    protected function casts(): array
    {
        return [
            'rp' => 'integer',
            'tipo_caso' => TipoCaso::class,
            'variante_08' => Variante08::class,
            'estado' => CasoEstado::class,
            'estado_desde_at' => 'datetime',
            'fecha_alta' => 'date',
            'costo' => 'integer',
            'costo_usd' => 'integer',
            'fecha_pago_unidad' => 'date',
            'estado_pago' => EstadoPago::class,
            'complicado' => 'boolean',
            'complicado_at' => 'datetime',
            'anulado_at' => 'datetime',
            'historico_at' => 'datetime',
            'vuelto_a_baja_at' => 'datetime',
            'ultimo_hito_at' => 'datetime',
        ];
    }

    /** Invariante 1: un caso no se borra (también lo impide un trigger en la base). */
    public function delete(): ?bool
    {
        throw new CasoNoSeBorra;
    }

    /** @return HasOne<Vehiculo, $this> */
    public function vehiculo(): HasOne
    {
        return $this->hasOne(Vehiculo::class);
    }

    /** @return BelongsTo<Compania, $this> */
    public function compania(): BelongsTo
    {
        return $this->belongsTo(Compania::class);
    }

    /** @return BelongsTo<Tramitador, $this> */
    public function tramitador(): BelongsTo
    {
        return $this->belongsTo(Tramitador::class);
    }

    /** @return BelongsTo<Provincia, $this> */
    public function retiroProvincia(): BelongsTo
    {
        return $this->belongsTo(Provincia::class, 'retiro_provincia_id');
    }

    /** @return HasMany<FormularioBaja, $this> */
    public function formularios(): HasMany
    {
        return $this->hasMany(FormularioBaja::class);
    }

    /** @return HasMany<HitoCaso, $this> */
    public function hitos(): HasMany
    {
        return $this->hasMany(HitoCaso::class);
    }

    /** @return HasMany<PiezaPedida, $this> */
    public function piezasPedidas(): HasMany
    {
        return $this->hasMany(PiezaPedida::class);
    }

    /** @return HasMany<DocumentoCaso, $this> */
    public function documentos(): HasMany
    {
        return $this->hasMany(DocumentoCaso::class);
    }

    /** @return HasMany<FotoCaso, $this> */
    public function fotos(): HasMany
    {
        return $this->hasMany(FotoCaso::class);
    }

    /** @return HasMany<CasoEstadoHistorial, $this> */
    public function historialEstados(): HasMany
    {
        return $this->hasMany(CasoEstadoHistorial::class);
    }

    /** @return HasMany<Traslado, $this> */
    public function traslados(): HasMany
    {
        return $this->hasMany(Traslado::class);
    }

    /** @return HasManyThrough<TramoTraslado, Traslado, $this> los vigentes, en orden */
    public function tramos(): HasManyThrough
    {
        return $this->hasManyThrough(TramoTraslado::class, Traslado::class)->whereNull('tramos_traslado.cancelado_at')->orderBy('tramos_traslado.id');
    }

    /** @return BelongsToMany<FacturaProveedor, $this> */
    public function facturas(): BelongsToMany
    {
        return $this->belongsToMany(FacturaProveedor::class, 'facturas_proveedor_casos', 'caso_id', 'factura_proveedor_id')->withPivot('importe_asignado');
    }

    /** @return HasMany<GastoCaso, $this> */
    public function gastos(): HasMany
    {
        return $this->hasMany(GastoCaso::class);
    }

    /** @return BelongsTo<CotizacionDolar, $this> */
    public function cotizacion(): BelongsTo
    {
        return $this->belongsTo(CotizacionDolar::class, 'cotizacion_id');
    }
}
