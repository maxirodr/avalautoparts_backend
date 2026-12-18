<?php

declare(strict_types=1);

namespace App\Shared\Borradores;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * "Las cargas largas se van guardando solas" (§4, ADR-006 §5): apunte de lo cargado, por persona.
 * No valida reglas ni asigna nada (el RP se asigna recién al confirmar el alta).
 *
 * @property int $id
 * @property int $user_id
 * @property string $tipo
 * @property string $clave
 * @property array<array-key, mixed> $payload
 * @property int $version
 * @property Carbon $updated_at
 */
final class Borrador extends Model
{
    protected $table = 'borradores';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['payload' => 'array', 'version' => 'integer'];
    }
}
