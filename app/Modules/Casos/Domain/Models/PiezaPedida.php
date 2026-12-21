<?php

declare(strict_types=1);

namespace App\Modules\Casos\Domain\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Una pieza del catálogo que administración pide al dar de alta (§6.2): recuperable o no recuperable que conviene
 * stockear.
 *
 * @property int $caso_id
 * @property string $pieza_catalogo_uuid
 * @property bool $recuperable
 */
final class PiezaPedida extends Model
{
    public const null UPDATED_AT = null;

    public $incrementing = false;

    protected $table = 'casos_piezas_pedidas';

    protected $primaryKey = 'caso_id';

    protected $guarded = [];

    protected function casts(): array
    {
        return ['recuperable' => 'boolean'];
    }
}
