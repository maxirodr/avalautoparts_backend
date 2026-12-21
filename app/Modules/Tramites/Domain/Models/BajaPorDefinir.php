<?php

declare(strict_types=1);

namespace App\Modules\Tramites\Domain\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;

/**
 * Un 08 que volvió al circuito de baja (§6.11) y todavía no tiene tipo de baja. Con `tramite_id`, ya se eligió.
 *
 * @property int $id
 * @property int $caso_id
 * @property int|null $tramite_id
 * @property CarbonImmutable $created_at
 */
final class BajaPorDefinir extends Model
{
    protected $table = 'bajas_por_definir';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['created_at' => 'immutable_datetime', 'updated_at' => 'immutable_datetime'];
    }
}
