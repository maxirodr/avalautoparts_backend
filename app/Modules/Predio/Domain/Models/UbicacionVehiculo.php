<?php

declare(strict_types=1);

namespace App\Modules\Predio\Domain\Models;

use App\Modules\Predio\Domain\Enums\MotivoUbicacion;
use App\Modules\Predio\Domain\Enums\SituacionVehiculo;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Dónde está cada vehículo y desde cuándo (§6.1, §6.2; modelo de datos §8). La fila vigente es la de
 * `retirado_at` NULL (una sola por vehículo, UNIQUE generado). Cerrarla es lo único que libera el lugar.
 *
 * @property int $id
 * @property string $uuid
 * @property int $caso_id
 * @property int|null $estructura_id
 * @property SituacionVehiculo $situacion
 * @property int|null $ubicacion_id
 * @property int|null $sector_id
 * @property int|null $estanteria_id
 * @property string|null $parte
 * @property MotivoUbicacion $motivo
 * @property CarbonImmutable $desde_at
 * @property CarbonImmutable|null $retirado_at
 * @property int|null $retirado_por
 * @property MotivoUbicacion|null $motivo_retiro
 * @property int|null $created_by
 * @property-read Sector|null $sector
 * @property-read Ubicacion|null $ubicacion
 */
final class UbicacionVehiculo extends Model
{
    use HasUuids;

    protected $table = 'ubicaciones_vehiculo';

    protected $guarded = ['id', 'vigente_clave'];

    /** @return list<string> */
    public function uniqueIds(): array
    {
        return ['uuid'];
    }

    /** @return BelongsTo<Sector, $this> */
    public function sector(): BelongsTo
    {
        return $this->belongsTo(Sector::class);
    }

    /** @return BelongsTo<Ubicacion, $this> */
    public function ubicacion(): BelongsTo
    {
        return $this->belongsTo(Ubicacion::class);
    }

    /**
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    public function scopeVigentes(Builder $query): Builder
    {
        return $query->whereNull('retirado_at');
    }

    protected function casts(): array
    {
        return [
            'situacion' => SituacionVehiculo::class,
            'motivo' => MotivoUbicacion::class,
            'motivo_retiro' => MotivoUbicacion::class,
            'desde_at' => 'immutable_datetime',
            'retirado_at' => 'immutable_datetime',
        ];
    }
}
