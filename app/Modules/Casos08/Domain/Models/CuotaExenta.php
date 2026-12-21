<?php

declare(strict_types=1);

namespace App\Modules\Casos08\Domain\Models;

use App\Modules\Casos08\Domain\Enums\TipoExencion;
use Illuminate\Database\Eloquent\Model;

/**
 * Cómo impactó la exención en cada cuota (§6.11).
 *
 * @property int $id
 * @property int $exencion_id
 * @property string $cuota
 * @property int $centesimas
 * @property TipoExencion $tipo
 */
final class CuotaExenta extends Model
{
    public $timestamps = false;

    protected $table = 'exenciones_cuotas';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'centesimas' => 'integer',
            'tipo' => TipoExencion::class,
        ];
    }
}
