<?php

declare(strict_types=1);

namespace App\Modules\Avisos\Domain\Models;

use App\Modules\Avisos\Domain\Enums\Canal;
use App\Modules\Avisos\Domain\Enums\EstadoDestinatario;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * A quién le llegó un aviso y por qué canal: una persona (bandeja o su correo) o un tramitador (correo).
 * Es el registro de "qué se avisó, a quién y cuándo" (§6.1).
 *
 * @property int $id
 * @property int $aviso_id
 * @property int|null $user_id
 * @property int|null $compania_id
 * @property int|null $tramitador_id
 * @property string|null $email
 * @property Canal $canal
 * @property EstadoDestinatario $estado
 * @property Carbon|null $enviado_at
 * @property Carbon|null $leido_at
 * @property string|null $error
 * @property Carbon $created_at
 * @property-read Aviso $aviso
 */
final class AvisoDestinatario extends Model
{
    public const null UPDATED_AT = null;

    protected $table = 'avisos_destinatarios';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'canal' => Canal::class,
            'estado' => EstadoDestinatario::class,
            'enviado_at' => 'datetime',
            'leido_at' => 'datetime',
            'created_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<Aviso, $this> */
    public function aviso(): BelongsTo
    {
        return $this->belongsTo(Aviso::class);
    }
}
