<?php

declare(strict_types=1);

namespace App\Modules\Casos\Domain\Models;

use App\Models\User;
use App\Modules\Casos\Domain\Enums\EstadoTraslado;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * El viaje de un vehículo, con su orden numerada (§6.1).
 *
 * @property int $id
 * @property string $uuid
 * @property int $caso_id
 * @property int $numero_orden
 * @property EstadoTraslado $estado
 * @property string $origen_ubicacion_uuid
 * @property string $destino_ubicacion_uuid
 * @property Carbon $emitida_at
 * @property string|null $comentario
 * @property int|null $created_by
 * @property-read Caso $caso
 * @property-read Collection<int, TramoTraslado> $tramos
 * @property-read User|null $responsable
 */
final class Traslado extends Model
{
    use HasUuids;

    protected $table = 'traslados';

    protected $guarded = ['id'];

    /** @return list<string> */
    public function uniqueIds(): array
    {
        return ['uuid'];
    }

    protected function casts(): array
    {
        return ['estado' => EstadoTraslado::class, 'emitida_at' => 'datetime'];
    }

    /** @return BelongsTo<Caso, $this> */
    public function caso(): BelongsTo
    {
        return $this->belongsTo(Caso::class);
    }

    /** @return HasMany<TramoTraslado, $this> */
    public function tramos(): HasMany
    {
        return $this->hasMany(TramoTraslado::class)->orderBy('orden');
    }

    /** @return BelongsTo<User, $this> */
    public function responsable(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
