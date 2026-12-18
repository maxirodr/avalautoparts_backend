<?php

declare(strict_types=1);

namespace App\Modules\Predio\Domain\Models;

use App\Modules\Predio\Domain\Enums\TipoUbicacion;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property string $uuid
 * @property string $nombre
 * @property TipoUbicacion $tipo
 * @property bool $activo
 * @property int $orden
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

    protected function casts(): array
    {
        return ['tipo' => TipoUbicacion::class, 'activo' => 'boolean'];
    }
}
