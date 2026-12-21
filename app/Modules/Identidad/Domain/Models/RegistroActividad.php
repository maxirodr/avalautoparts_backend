<?php

declare(strict_types=1);

namespace App\Modules\Identidad\Domain\Models;

use App\Modules\Identidad\Domain\Enums\ResultadoActividad;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * Append-only (§5.2, ADR-004 §10): quién, qué, cuándo y desde dónde. Nunca el cuerpo del request.
 *
 * @property int $id
 * @property int|null $user_id
 * @property string $accion
 * @property ResultadoActividad $resultado
 * @property bool $excepcion
 * @property string|null $entidad
 * @property string|null $entidad_uuid
 * @property array<string, mixed>|null $detalle
 * @property string|null $ip
 * @property string|null $user_agent
 * @property int|null $ubicacion_id
 * @property Carbon $created_at
 */
final class RegistroActividad extends Model
{
    public const null UPDATED_AT = null;

    protected $table = 'registro_actividad';

    protected $guarded = ['id'];

    protected $dateFormat = 'Y-m-d H:i:s.v';

    protected function casts(): array
    {
        return ['resultado' => ResultadoActividad::class, 'excepcion' => 'boolean', 'detalle' => 'array'];
    }
}
