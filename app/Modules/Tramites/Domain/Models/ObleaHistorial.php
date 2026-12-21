<?php

declare(strict_types=1);

namespace App\Modules\Tramites\Domain\Models;

use App\Modules\Tramites\Domain\Enums\ObleaEstado;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

/**
 * Todo lo que le pasó a una oblea: el cruce con el ente. Solo se agrega.
 *
 * @property int $id
 * @property string $uuid
 * @property int $oblea_id
 * @property ObleaEstado|null $estado_desde
 * @property ObleaEstado $estado_hacia
 * @property int|null $pieza_id
 * @property string|null $motivo
 * @property int|null $archivo_id
 * @property CarbonImmutable $created_at
 * @property int|null $created_by
 */
final class ObleaHistorial extends Model
{
    use HasUuids;

    public const null UPDATED_AT = null;

    protected $table = 'obleas_historial';

    protected $guarded = ['id'];

    /** @return list<string> */
    public function uniqueIds(): array
    {
        return ['uuid'];
    }

    protected function casts(): array
    {
        return ['estado_desde' => ObleaEstado::class, 'estado_hacia' => ObleaEstado::class, 'created_at' => 'immutable_datetime'];
    }
}
