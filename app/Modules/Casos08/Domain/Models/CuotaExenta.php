<?php

declare(strict_types=1);

namespace App\Modules\Casos08\Domain\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Cuánto impactó la exención en cada cuota (§6.11).
 *
 * @property int $id
 * @property int $exencion_id
 * @property string $cuota
 * @property int $importe_exento
 */
final class CuotaExenta extends Model
{
    public $timestamps = false;

    protected $table = 'exenciones_cuotas';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'importe_exento' => 'integer',
        ];
    }
}
