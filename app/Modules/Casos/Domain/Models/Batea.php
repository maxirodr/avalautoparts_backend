<?php

declare(strict_types=1);

namespace App\Modules\Casos\Domain\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * Varios vehículos movidos juntos, con el costo del camión repartido en partes iguales (§6.1).
 *
 * @property int $id
 * @property string $uuid
 * @property int $numero
 * @property int $transporte_id
 * @property string|null $chofer
 * @property int|null $costo_total
 * @property int $unidades
 * @property string $origen_ubicacion_uuid
 * @property string $destino_ubicacion_uuid
 * @property Carbon|null $salida_at
 * @property Carbon|null $llegada_at
 * @property Carbon|null $cancelado_at
 * @property string|null $remito_talonario
 * @property string|null $cot
 * @property string|null $comentario
 * @property Carbon $created_at
 * @property int|null $created_by
 * @property-read Transporte $transporte
 * @property-read Collection<int, TramoTraslado> $tramos
 * @property-read User|null $responsable
 */
final class Batea extends Model
{
    use HasUuids;

    protected $table = 'bateas';

    protected $guarded = ['id'];

    /** @return list<string> */
    public function uniqueIds(): array
    {
        return ['uuid'];
    }

    protected function casts(): array
    {
        return ['costo_total' => 'integer', 'unidades' => 'integer', 'salida_at' => 'datetime', 'llegada_at' => 'datetime', 'cancelado_at' => 'datetime'];
    }

    /** @return BelongsTo<Transporte, $this> */
    public function transporte(): BelongsTo
    {
        return $this->belongsTo(Transporte::class);
    }

    /** @return HasMany<TramoTraslado, $this> */
    public function tramos(): HasMany
    {
        return $this->hasMany(TramoTraslado::class)->orderBy('id');
    }

    /** @return BelongsTo<User, $this> */
    public function responsable(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
