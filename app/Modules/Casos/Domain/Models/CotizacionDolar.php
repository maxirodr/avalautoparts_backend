<?php

declare(strict_types=1);

namespace App\Modules\Casos\Domain\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property Carbon $fecha
 * @property string $fuente
 * @property string $compra
 * @property string $venta
 * @property string $promedio
 * @property Carbon $obtenida_at
 */
final class CotizacionDolar extends Model
{
    public const string BANCO_NACION = 'banco_nacion';

    public const string MANUAL = 'manual';

    public $timestamps = false;

    protected $table = 'cotizaciones_dolar';

    protected $guarded = ['id', 'promedio'];

    protected function casts(): array
    {
        return ['fecha' => 'date', 'compra' => 'decimal:4', 'venta' => 'decimal:4', 'promedio' => 'decimal:4', 'obtenida_at' => 'datetime'];
    }
}
