<?php

declare(strict_types=1);

namespace App\Modules\Predio\Domain\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Letra dentro de un predio, con su tope propio (§6.2, D-246). Se desactiva, no se borra.
 *
 * @property int $id
 * @property string $uuid
 * @property int $ubicacion_id
 * @property string $letra
 * @property string|null $nombre
 * @property int $tope
 * @property bool $activo
 * @property int $orden
 * @property-read Ubicacion $ubicacion
 */
final class Zona extends Model
{
    use HasUuids;

    protected $table = 'zonas';

    protected $guarded = ['id'];

    /** @return list<string> */
    public function uniqueIds(): array
    {
        return ['uuid'];
    }

    /** @return BelongsTo<Ubicacion, $this> */
    public function ubicacion(): BelongsTo
    {
        return $this->belongsTo(Ubicacion::class);
    }

    /** @return HasMany<Sector, $this> */
    public function sectores(): HasMany
    {
        return $this->hasMany(Sector::class);
    }

    protected function casts(): array
    {
        return ['tope' => 'integer', 'activo' => 'boolean', 'orden' => 'integer'];
    }
}
