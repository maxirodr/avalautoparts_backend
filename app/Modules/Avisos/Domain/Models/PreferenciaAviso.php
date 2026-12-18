<?php

declare(strict_types=1);

namespace App\Modules\Avisos\Domain\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Si la persona recibe sus avisos también por correo (§4). Sin fila = no: arranca desactivado
 * y se activa para quienes el cliente indique (DH-18).
 *
 * @property int $user_id
 * @property bool $recibir_email
 * @property int|null $updated_by
 */
final class PreferenciaAviso extends Model
{
    public const null CREATED_AT = null;

    public $incrementing = false;

    protected $table = 'avisos_preferencias';

    protected $primaryKey = 'user_id';

    protected $guarded = [];

    protected function casts(): array
    {
        return ['recibir_email' => 'boolean'];
    }
}
