<?php

declare(strict_types=1);

namespace App\Modules\Casos\Domain\Models;

use App\Modules\Casos\Domain\Enums\TipoVehiculo;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * La ficha física, 1:1 con el caso (§6.1).
 *
 * @property int $id
 * @property string $uuid
 * @property int $caso_id
 * @property string|null $dominio
 * @property int|null $marca_id
 * @property int|null $modelo_id
 * @property string|null $submodelo
 * @property int|null $anio
 * @property TipoVehiculo|null $tipo_vehiculo
 * @property int|null $combustible_id
 * @property bool $tiene_gnc
 * @property int|null $color_id
 * @property string|null $marca_motor
 * @property string|null $numero_motor
 * @property string|null $marca_chasis
 * @property string|null $numero_chasis
 * @property int|null $created_by
 * @property-read Marca|null $marca
 * @property-read Modelo|null $modelo
 * @property-read Combustible|null $combustible
 * @property-read Color|null $color
 */
final class Vehiculo extends Model
{
    use HasUuids;

    protected $table = 'vehiculos';

    protected $guarded = ['id'];

    /** @return list<string> */
    public function uniqueIds(): array
    {
        return ['uuid'];
    }

    protected function casts(): array
    {
        return ['tipo_vehiculo' => TipoVehiculo::class, 'tiene_gnc' => 'boolean', 'anio' => 'integer'];
    }

    /** @return BelongsTo<Marca, $this> */
    public function marca(): BelongsTo
    {
        return $this->belongsTo(Marca::class);
    }

    /** @return BelongsTo<Modelo, $this> */
    public function modelo(): BelongsTo
    {
        return $this->belongsTo(Modelo::class);
    }

    /** @return BelongsTo<Combustible, $this> */
    public function combustible(): BelongsTo
    {
        return $this->belongsTo(Combustible::class);
    }

    /** @return BelongsTo<Color, $this> */
    public function color(): BelongsTo
    {
        return $this->belongsTo(Color::class);
    }
}
