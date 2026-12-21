<?php

declare(strict_types=1);

namespace App\Modules\Casos\Domain\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property string $uuid
 * @property int $compania_id
 * @property string $nombre
 * @property string $email
 * @property string|null $telefono
 * @property bool $activo
 * @property-read Compania $compania
 */
final class Tramitador extends Model
{
    use HasUuids;

    protected $table = 'tramitadores';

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

    /** @return BelongsTo<Compania, $this> */
    public function compania(): BelongsTo
    {
        return $this->belongsTo(Compania::class);
    }
}
