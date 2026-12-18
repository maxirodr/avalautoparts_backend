<?php

declare(strict_types=1);

namespace App\Modules\Avisos\Domain\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * Un aviso, una sola vez (§4): `idempotency_key` única hace que un doble clic, un reintento
 * o el scheduler corriendo dos veces no lo dupliquen. `sujeto_*` es el acceso directo a lo que lo originó.
 *
 * @property int $id
 * @property string $uuid
 * @property string $tipo
 * @property string $titulo
 * @property string $cuerpo
 * @property string|null $sujeto_tipo
 * @property string|null $sujeto_uuid
 * @property string|null $evento_id
 * @property string $idempotency_key
 * @property int|null $created_by
 * @property Carbon $created_at
 * @property-read \Illuminate\Database\Eloquent\Collection<int, AvisoDestinatario> $destinatarios
 */
final class Aviso extends Model
{
    use HasUuids;

    protected $table = 'avisos';

    protected $guarded = ['id'];

    /** @return list<string> */
    public function uniqueIds(): array
    {
        return ['uuid'];
    }

    /** @return HasMany<AvisoDestinatario, $this> */
    public function destinatarios(): HasMany
    {
        return $this->hasMany(AvisoDestinatario::class);
    }
}
