<?php

declare(strict_types=1);

namespace App\Modules\Casos\Domain\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property string $nombre
 */
final class Marca extends Model
{
    public $timestamps = true;

    protected $table = 'marcas';

    protected $guarded = ['id'];
}
