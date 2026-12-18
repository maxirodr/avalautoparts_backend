<?php

declare(strict_types=1);

namespace App\Modules\Casos\Domain\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

/**
 * Un transporte o grúa, propio o de un tercero (§6.1).
 *
 * @property int $id
 * @property string $uuid
 * @property string $razon_social
 * @property string|null $cuit
 * @property bool $propio
 * @property list<string> $emails
 * @property string|null $telefono
 * @property string|null $direccion
 * @property bool $activo
 */
final class Transporte extends Model
{
    use HasUuids;

    protected $table = 'transportes';

    protected $guarded = ['id'];

    /** @return list<string> */
    public function uniqueIds(): array
    {
        return ['uuid'];
    }

    protected function casts(): array
    {
        return ['emails' => 'array', 'propio' => 'boolean', 'activo' => 'boolean'];
    }
}
