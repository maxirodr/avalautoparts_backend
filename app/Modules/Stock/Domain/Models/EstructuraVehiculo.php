<?php

declare(strict_types=1);

namespace App\Modules\Stock\Domain\Models;

use App\Modules\Stock\Domain\Enums\EstadoEstructura;
use App\Modules\Stock\Domain\Enums\TipoEstructura;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * El chasis o la cabina de un vehículo partido (§6.4, D-281, D-288). No tiene número propio: es del mismo caso y
 * lleva el RP del vehículo. Tiene su propia ubicación (Predio) y las piezas que le quedan puestas apuntan a ella.
 *
 * @property int $id
 * @property string $uuid
 * @property int $caso_id
 * @property string|null $tipo_vehiculo
 * @property TipoEstructura $tipo
 * @property EstadoEstructura $estado
 * @property CarbonImmutable $partido_at
 * @property int|null $partido_por
 */
final class EstructuraVehiculo extends Model
{
    use HasUuids;

    protected $table = 'estructuras_vehiculo';

    protected $guarded = ['id'];

    /** @return list<string> */
    public function uniqueIds(): array
    {
        return ['uuid'];
    }

    /** @return HasMany<Pieza, $this> */
    public function piezas(): HasMany
    {
        return $this->hasMany(Pieza::class, 'estructura_id');
    }

    protected function casts(): array
    {
        return [
            'tipo' => TipoEstructura::class,
            'estado' => EstadoEstructura::class,
            'partido_at' => 'immutable_datetime',
        ];
    }
}
