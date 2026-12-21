<?php

declare(strict_types=1);

namespace App\Modules\Casos\Domain\Models;

use App\Models\User;
use App\Modules\Casos\Domain\Enums\TipoHito;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Un movimiento del caso con su fecha (§6.1: "cada movimiento queda registrado con su estado").
 *
 * @property int $id
 * @property string $uuid
 * @property int $caso_id
 * @property TipoHito $tipo
 * @property Carbon $ocurrido_at
 * @property string|null $comentario
 * @property int|null $archivo_id
 * @property int|null $created_by
 * @property Carbon $created_at
 * @property-read User|null $registradoPor
 */
final class HitoCaso extends Model
{
    use HasUuids;

    protected $table = 'hitos_caso';

    protected $guarded = ['id'];

    /** @return list<string> */
    public function uniqueIds(): array
    {
        return ['uuid'];
    }

    protected function casts(): array
    {
        return ['tipo' => TipoHito::class, 'ocurrido_at' => 'datetime'];
    }

    /** @return BelongsTo<User, $this> */
    public function registradoPor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
