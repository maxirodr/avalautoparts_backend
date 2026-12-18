<?php

declare(strict_types=1);

namespace App\Shared\Parametros;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * Append-only: cada cambio de valor con su vigencia ("qué regía el 3 de marzo", §12).
 *
 * @property int $id
 * @property int $parametro_id
 * @property mixed $valor_anterior
 * @property mixed $valor_nuevo
 * @property Carbon $vigente_desde
 * @property Carbon|null $vigente_hasta
 * @property string|null $motivo
 * @property int|null $created_by
 */
final class ParametroHistorial extends Model
{
    public const null UPDATED_AT = null;

    protected $table = 'parametros_historial';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'valor_anterior' => 'json',
            'valor_nuevo' => 'json',
            'vigente_desde' => 'datetime',
            'vigente_hasta' => 'datetime',
        ];
    }
}
