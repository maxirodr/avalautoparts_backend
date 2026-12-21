<?php

declare(strict_types=1);

namespace App\Modules\Casos\Domain\Models;

use App\Shared\Archivos\Archivo;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Carbon;

/**
 * Un pago que cubre una o varias facturas del proveedor (§6.1).
 *
 * @property int $id
 * @property string $uuid
 * @property int $numero
 * @property int|null $compania_id
 * @property Carbon $fecha
 * @property int $importe_total
 * @property string $medio
 * @property int|null $archivo_id
 * @property-read Compania|null $compania
 * @property-read Archivo|null $archivo
 * @property-read Collection<int, FacturaProveedor> $facturas
 */
final class OrdenPago extends Model
{
    protected $table = 'ordenes_pago';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['fecha' => 'date', 'importe_total' => 'integer'];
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

    /** @return BelongsToMany<FacturaProveedor, $this> */
    public function facturas(): BelongsToMany
    {
        return $this->belongsToMany(FacturaProveedor::class, 'ordenes_pago_facturas', 'orden_pago_id', 'factura_proveedor_id')->withPivot('importe_imputado');
    }
}
