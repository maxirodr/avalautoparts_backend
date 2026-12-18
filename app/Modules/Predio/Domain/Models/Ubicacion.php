<?php

declare(strict_types=1);

namespace App\Modules\Predio\Domain\Models;

use App\Modules\Predio\Domain\Enums\TipoUbicacion;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Una de las cinco ubicaciones o un depósito de terceros (§6.4). "Predio", "depósito" y "sucursal"
 * no son tablas: son ubicaciones con esa función (`ubicaciones_funciones`).
 *
 * @property int $id
 * @property string $uuid
 * @property string $nombre
 * @property TipoUbicacion $tipo
 * @property string|null $direccion
 * @property bool $activo
 * @property int $orden
 * @property-read Collection<int, Zona> $zonas
 */
final class Ubicacion extends Model
{
    use HasUuids;

    protected $table = 'ubicaciones';

    protected $guarded = ['id'];

    /** @return list<string> */
    public function uniqueIds(): array
    {
        return ['uuid'];
    }

    /** @return HasMany<Zona, $this> */
    public function zonas(): HasMany
    {
        return $this->hasMany(Zona::class);
    }

    protected function casts(): array
    {
        return ['tipo' => TipoUbicacion::class, 'activo' => 'boolean'];
    }
}
