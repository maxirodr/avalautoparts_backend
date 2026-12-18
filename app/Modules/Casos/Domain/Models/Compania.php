<?php

declare(strict_types=1);

namespace App\Modules\Casos\Domain\Models;

use App\Modules\Casos\Domain\Enums\Costo04c;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Una compañía (aseguradora) con sus tramitadores (§6.1).
 *
 * @property int $id
 * @property string $uuid
 * @property string $razon_social
 * @property string|null $cuit
 * @property list<string> $emails
 * @property string|null $telefono
 * @property string|null $direccion
 * @property Costo04c|null $costo_04c
 * @property bool $activo
 */
final class Compania extends Model
{
    use HasUuids;

    protected $table = 'companias';

    protected $guarded = ['id'];

    /** @return list<string> */
    public function uniqueIds(): array
    {
        return ['uuid'];
    }

    protected function casts(): array
    {
        return ['emails' => 'array', 'costo_04c' => Costo04c::class, 'activo' => 'boolean'];
    }

    /** @return HasMany<Tramitador, $this> */
    public function tramitadores(): HasMany
    {
        return $this->hasMany(Tramitador::class);
    }
}
