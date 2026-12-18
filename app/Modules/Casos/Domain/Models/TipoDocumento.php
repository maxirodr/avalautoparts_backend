<?php

declare(strict_types=1);

namespace App\Modules\Casos\Domain\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property string $codigo
 * @property string $nombre
 * @property list<string> $requerido_para
 * @property bool $activo
 * @property int $orden
 */
final class TipoDocumento extends Model
{
    protected $table = 'tipos_documento';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['requerido_para' => 'array', 'activo' => 'boolean'];
    }
}
