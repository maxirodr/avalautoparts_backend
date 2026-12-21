<?php

declare(strict_types=1);

namespace App\Modules\Casos\Domain\Models;

use App\Models\User;
use App\Modules\Casos\Domain\Enums\CasoEstado;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Historial append-only de los estados del caso.
 *
 * @property int $id
 * @property int $caso_id
 * @property CasoEstado|null $estado_desde
 * @property CasoEstado $estado_hacia
 * @property string|null $motivo
 * @property Carbon $created_at
 * @property int|null $created_by
 * @property-read User|null $registradoPor
 */
final class CasoEstadoHistorial extends Model
{
    public const null UPDATED_AT = null;

    protected $table = 'casos_estados_historial';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['estado_desde' => CasoEstado::class, 'estado_hacia' => CasoEstado::class, 'created_at' => 'datetime'];
    }

    /** @return BelongsTo<User, $this> */
    public function registradoPor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
