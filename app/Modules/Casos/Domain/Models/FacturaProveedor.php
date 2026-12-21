<?php

declare(strict_types=1);

namespace App\Modules\Casos\Domain\Models;

use App\Shared\Archivos\Archivo;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Carbon;

/**
 * La factura del proveedor, que puede cubrir varios vehículos (§6.1).
 *
 * @property int $id
 * @property string $uuid
 * @property int|null $compania_id
 * @property string|null $emisor_razon_social
 * @property string $tipo_comprobante
 * @property string $numero
 * @property Carbon $fecha
 * @property int $importe_total
 * @property bool $sin_detalle
 * @property int|null $archivo_id
 * @property-read Compania|null $compania
 * @property-read Archivo|null $archivo
 * @property-read Collection<int, Caso> $casos
 * @property-read Collection<int, OrdenPago> $ordenes
 */
final class FacturaProveedor extends Model
{
    use HasUuids;

    protected $table = 'facturas_proveedor';

    protected $guarded = ['id'];

    /** @return list<string> */
    public function uniqueIds(): array
    {
        return ['uuid'];
    }

    protected function casts(): array
    {
        return ['fecha' => 'date', 'importe_total' => 'integer', 'sin_detalle' => 'boolean'];
    }

    /** Lo que falta pagar, en centavos. Necesita `ordenes` cargada. */
    public function saldo(): int
    {
        return $this->importe_total - (int) $this->ordenes->sum(static fn (OrdenPago $o): int => (int) $o->getRelationValue('pivot')->importe_imputado);
    }

    /** @return BelongsTo<Compania, $this> */
    public function compania(): BelongsTo
    {
        return $this->belongsTo(Compania::class);
    }

    /** @return BelongsTo<Archivo, $this> */
    public function archivo(): BelongsTo
    {
        return $this->belongsTo(Archivo::class);
    }

    /** @return BelongsToMany<Caso, $this> */
    public function casos(): BelongsToMany
    {
        return $this->belongsToMany(Caso::class, 'facturas_proveedor_casos', 'factura_proveedor_id', 'caso_id')->withPivot('importe_asignado');
    }

    /** @return BelongsToMany<OrdenPago, $this> */
    public function ordenes(): BelongsToMany
    {
        return $this->belongsToMany(OrdenPago::class, 'ordenes_pago_facturas', 'factura_proveedor_id', 'orden_pago_id')->withPivot('importe_imputado');
    }
}
