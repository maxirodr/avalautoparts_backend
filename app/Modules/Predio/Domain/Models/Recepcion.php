<?php

declare(strict_types=1);

namespace App\Modules\Predio\Domain\Models;

use App\Modules\Predio\Domain\Enums\EstadoRecepcion;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * El registro del receptor desde el celular (§6.2). El uuid lo genera el celular: es la clave del reenvío.
 *
 * @property int $id
 * @property string $uuid
 * @property int $caso_id
 * @property int $recibida_por
 * @property CarbonImmutable $recibida_at
 * @property bool $apto
 * @property string|null $motivo_no_apto
 * @property bool $caso_sin_fotos
 * @property bool $por_identificar
 * @property CarbonImmutable|null $identificada_at
 * @property string|null $comentario
 * @property EstadoRecepcion $estado
 * @property CarbonImmutable|null $cerrada_at
 * @property int|null $ubicacion_vehiculo_id
 * @property-read UbicacionVehiculo|null $ubicacionVehiculo
 * @property-read \Illuminate\Database\Eloquent\Collection<int, RecepcionDiferencia> $diferencias
 */
final class Recepcion extends Model
{
    use HasUuids;

    protected $table = 'recepciones';

    protected $guarded = ['id'];

    /** @return list<string> */
    public function uniqueIds(): array
    {
        return ['uuid'];
    }

    /** @return BelongsTo<UbicacionVehiculo, $this> */
    public function ubicacionVehiculo(): BelongsTo
    {
        return $this->belongsTo(UbicacionVehiculo::class);
    }

    /** @return HasMany<RecepcionDiferencia, $this> */
    public function diferencias(): HasMany
    {
        return $this->hasMany(RecepcionDiferencia::class);
    }

    protected function casts(): array
    {
        return [
            'apto' => 'boolean',
            'caso_sin_fotos' => 'boolean',
            'por_identificar' => 'boolean',
            'estado' => EstadoRecepcion::class,
            'recibida_at' => 'immutable_datetime',
            'cerrada_at' => 'immutable_datetime',
            'identificada_at' => 'immutable_datetime',
        ];
    }
}
