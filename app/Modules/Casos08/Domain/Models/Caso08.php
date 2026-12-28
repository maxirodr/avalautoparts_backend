<?php

declare(strict_types=1);

namespace App\Modules\Casos08\Domain\Models;

use App\Models\User;
use App\Modules\Casos08\Domain\Enums\ACargoDe;
use App\Modules\Casos08\Domain\Enums\Camino;
use App\Modules\Casos08\Domain\Enums\EntePatente;
use App\Modules\Casos08\Domain\Enums\TipoTransferencia;
use App\Shared\Archivos\Archivo;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Carbon;

/**
 * El 08 con sus datos de entrada y su recorrido (§6.11). Uno por caso.
 *
 * @property int $caso_id
 * @property string|null $radicacion_origen
 * @property int|null $radicacion_provincia_id
 * @property string|null $radicacion_actual
 * @property int|null $radicacion_actual_provincia_id
 * @property EntePatente|null $patente_ente
 * @property string|null $tipo_gestion
 * @property bool|null $lleva_factura
 * @property bool $factura_determinada
 * @property int|null $deuda_patentes
 * @property int|null $deuda_multas
 * @property Camino|null $camino
 * @property Carbon|null $espera_desde
 * @property Carbon|null $espera_vence_at
 * @property bool $a_autofacturar
 * @property string|null $venta_cliente
 * @property Carbon|null $venta_fecha
 * @property int|null $venta_archivo_id
 * @property bool|null $denuncia_requerida
 * @property Carbon|null $decidido_desarmar_at
 * @property int|null $decidido_desarmar_por
 * @property-read User|null $decididoDesarmarPor
 * @property string|null $decidido_desarmar_motivo
 * @property Carbon|null $cerrado_at
 * @property int|null $updated_by
 * @property-read Collection<int, Transferencia08> $transferencias
 * @property-read Collection<int, ComprobanteCompra08> $compras
 * @property-read Collection<int, TramiteImpositivo> $tramites
 * @property-read Collection<int, Tenencia08> $tenencias
 * @property-read Collection<int, CuotaPatente> $cuotas
 * @property-read Collection<int, Multa> $multas
 * @property-read ExencionPatente|null $exencion
 * @property-read DenunciaVenta|null $denuncia
 * @property-read Archivo|null $archivoVenta
 */
final class Caso08 extends Model
{
    public $incrementing = false;

    protected $table = 'casos_08';

    protected $primaryKey = 'caso_id';

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'patente_ente' => EntePatente::class,
            'lleva_factura' => 'boolean',
            'factura_determinada' => 'boolean',
            'deuda_patentes' => 'integer',
            'deuda_multas' => 'integer',
            'camino' => Camino::class,
            'espera_desde' => 'date',
            'espera_vence_at' => 'date',
            'a_autofacturar' => 'boolean',
            'venta_fecha' => 'date',
            'denuncia_requerida' => 'boolean',
            'decidido_desarmar_at' => 'datetime',
            'cerrado_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<User, $this> */
    public function decididoDesarmarPor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'decidido_desarmar_por');
    }

    /** @return HasMany<Transferencia08, $this> */
    public function transferencias(): HasMany
    {
        return $this->hasMany(Transferencia08::class, 'caso_id', 'caso_id')->orderBy('id');
    }

    /** @return HasMany<ComprobanteCompra08, $this> */
    public function compras(): HasMany
    {
        return $this->hasMany(ComprobanteCompra08::class, 'caso_id', 'caso_id')->orderBy('id');
    }

    /** @return HasMany<TramiteImpositivo, $this> */
    public function tramites(): HasMany
    {
        return $this->hasMany(TramiteImpositivo::class, 'caso_id', 'caso_id')->orderBy('id');
    }

    /** @return HasMany<Tenencia08, $this> */
    public function tenencias(): HasMany
    {
        return $this->hasMany(Tenencia08::class, 'caso_id', 'caso_id')->orderBy('id');
    }

    /** @return HasMany<CuotaPatente, $this> */
    public function cuotas(): HasMany
    {
        return $this->hasMany(CuotaPatente::class, 'caso_id', 'caso_id')->orderBy('id');
    }

    /** @return HasMany<Multa, $this> */
    public function multas(): HasMany
    {
        return $this->hasMany(Multa::class, 'caso_id', 'caso_id')->orderBy('id');
    }

    /** @return HasOne<ExencionPatente, $this> */
    public function exencion(): HasOne
    {
        return $this->hasOne(ExencionPatente::class, 'caso_id', 'caso_id');
    }

    /** @return HasOne<DenunciaVenta, $this> */
    public function denuncia(): HasOne
    {
        return $this->hasOne(DenunciaVenta::class, 'caso_id', 'caso_id');
    }

    /** @return BelongsTo<Archivo, $this> */
    public function archivoVenta(): BelongsTo
    {
        return $this->belongsTo(Archivo::class, 'venta_archivo_id');
    }

    /** Patentes, multas y seguro de flota, en centavos. El seguro es siempre de la empresa. */
    public function costoDeMantenimiento(ACargoDe $quien): int
    {
        $seguros = $quien === ACargoDe::Aval ? $this->tenencias->sum(static fn (Tenencia08 $t): int => (int) $t->seguros->sum('importe_cuota')) : 0;

        return (int) $this->cuotas->where('a_cargo_de', $quien)->sum('importe') + (int) $this->multas->where('a_cargo_de', $quien)->sum('importe') + (int) $seguros;
    }

    /** Terminó cuando el título pasó al comprador y no queda trámite ni cuota sin hacer. */
    public function estaTerminado(): bool
    {
        return $this->transferencias()->whereIn('tipo', [TipoTransferencia::ACliente->value, TipoTransferencia::DirectaComprador->value])->exists()
            && ! $this->tramites()->whereNull('fecha')->exists()
            && ! $this->cuotas()->whereNull('pagada_at')->exists();
    }
}
