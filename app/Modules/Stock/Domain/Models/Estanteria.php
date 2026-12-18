<?php

declare(strict_types=1);

namespace App\Modules\Stock\Domain\Models;

use App\Modules\Stock\Domain\Enums\TipoEstanteria;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

/**
 * Estantería o "sector con nombre" de un depósito de autopartes (§6.4), con los nombres que ya usan.
 * `capacidad` NULL = no limita nada; si la tiene, se muestran los lugares libres.
 *
 * @property int $id
 * @property string $uuid
 * @property int $ubicacion_id
 * @property string $nombre
 * @property TipoEstanteria $tipo
 * @property int|null $capacidad
 * @property bool $activo
 */
final class Estanteria extends Model
{
    use HasUuids;

    protected $table = 'estanterias';

    protected $guarded = ['id'];

    /** @return list<string> */
    public function uniqueIds(): array
    {
        return ['uuid'];
    }

    protected function casts(): array
    {
        return ['tipo' => TipoEstanteria::class, 'capacidad' => 'integer', 'activo' => 'boolean'];
    }
}
