<?php

declare(strict_types=1);

namespace App\Modules\Stock\Domain\Models;

use App\Shared\Archivos\Archivo;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Una foto propia de la pieza (§6.4).
 *
 * @property int $id
 * @property string $uuid
 * @property int $pieza_id
 * @property int $archivo_id
 * @property int $orden
 * @property int|null $created_by
 * @property-read Archivo $archivo
 */
final class FotoPieza extends Model
{
    use HasUuids;

    protected $table = 'fotos_pieza';

    protected $guarded = ['id'];

    /** @return list<string> */
    public function uniqueIds(): array
    {
        return ['uuid'];
    }

    /** @return BelongsTo<Archivo, $this> */
    public function archivo(): BelongsTo
    {
        return $this->belongsTo(Archivo::class);
    }

    protected function casts(): array
    {
        return ['orden' => 'integer'];
    }
}
