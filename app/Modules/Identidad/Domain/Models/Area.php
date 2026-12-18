<?php

declare(strict_types=1);

namespace App\Modules\Identidad\Domain\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property string $uuid
 * @property string $nombre
 * @property bool $activo
 */
final class Area extends Model
{
    use HasUuids;

    protected $table = 'areas';

    protected $guarded = ['id'];

    /** @return list<string> */
    public function uniqueIds(): array
    {
        return ['uuid'];
    }

    protected function casts(): array
    {
        return ['activo' => 'boolean'];
    }
}
