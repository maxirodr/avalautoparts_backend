<?php

declare(strict_types=1);

namespace App\Modules\Casos\Domain\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $marca_id
 * @property string $nombre
 * @property bool $activo
 * @property-read Marca $marca
 */
final class Modelo extends Model
{
    protected $table = 'modelos';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['activo' => 'boolean'];
    }

    /** @return BelongsTo<Marca, $this> */
    public function marca(): BelongsTo
    {
        return $this->belongsTo(Marca::class);
    }
}
