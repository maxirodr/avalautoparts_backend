<?php

declare(strict_types=1);

namespace App\Modules\Casos\Domain\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property string $nombre
 */
final class Combustible extends Model
{
    public $timestamps = false;

    protected $table = 'combustibles';

    protected $guarded = ['id'];
}
