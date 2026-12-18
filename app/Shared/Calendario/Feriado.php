<?php

declare(strict_types=1);

namespace App\Shared\Calendario;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * @property Carbon $fecha
 * @property string $descripcion
 * @property int|null $created_by
 */
final class Feriado extends Model
{
    public const null UPDATED_AT = null;

    public $incrementing = false;

    protected $table = 'feriados';

    protected $primaryKey = 'fecha';

    protected $keyType = 'string';

    protected $guarded = [];

    protected function casts(): array
    {
        return ['fecha' => 'date'];
    }
}
