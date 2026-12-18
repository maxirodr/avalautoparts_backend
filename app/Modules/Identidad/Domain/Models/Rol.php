<?php

declare(strict_types=1);

namespace App\Modules\Identidad\Domain\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

/**
 * Rol creado por el cliente (§5.1, §5.2). El código nunca pregunta por un rol: pregunta por permisos.
 *
 * @property int $id
 * @property string $uuid
 * @property string $nombre
 * @property int|null $area_id
 * @property bool $fijo
 * @property bool $solo_lectura
 * @property bool $externo
 * @property bool $activo
 * @property list<array{dias: list<int>, desde: string, hasta: string}>|null $franja_acceso
 * @property int|null $created_by
 * @property int|null $updated_by
 * @property-read Area|null $area
 * @property-read \Illuminate\Database\Eloquent\Collection<int, Permiso> $permisos
 * @property-read \Illuminate\Database\Eloquent\Collection<int, User> $usuarios
 */
final class Rol extends Model
{
    use HasUuids;

    protected $table = 'roles';

    protected $guarded = ['id'];

    /** @return list<string> */
    public function uniqueIds(): array
    {
        return ['uuid'];
    }

    protected function casts(): array
    {
        return [
            'fijo' => 'boolean',
            'solo_lectura' => 'boolean',
            'externo' => 'boolean',
            'activo' => 'boolean',
            'franja_acceso' => 'array',
        ];
    }

    /** @return BelongsTo<Area, $this> */
    public function area(): BelongsTo
    {
        return $this->belongsTo(Area::class);
    }

    /** @return BelongsToMany<Permiso, $this> */
    public function permisos(): BelongsToMany
    {
        return $this->belongsToMany(Permiso::class, 'rol_permiso', 'rol_id', 'permiso_id')
            ->withPivot('created_by', 'created_at');
    }

    /** @return BelongsToMany<User, $this> */
    public function usuarios(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'rol_user', 'rol_id', 'user_id');
    }
}
