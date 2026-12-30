<?php

declare(strict_types=1);

namespace App\Modules\Ordenes\Domain\Models;

use App\Modules\Ordenes\Domain\Enums\EstadoOrden;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

/**
 * Cada cambio de estado de una orden, con quién y cuándo: «cuánto tarda cada orden» (§6.10). Solo se agrega.
 *
 * @property int $id
 * @property string $uuid
 * @property int $orden_id
 * @property EstadoOrden|null $estado_desde
 * @property EstadoOrden $estado_hacia
 * @property string|null $motivo
 * @property CarbonImmutable $created_at
 * @property int|null $created_by
 */
final class OrdenHistorial extends Model
{
    use HasUuids;

    public const UPDATED_AT = null;

    protected $table = 'ordenes_desarme_historial';

    protected $guarded = ['id'];

    /** @return list<string> */
    public function uniqueIds(): array
    {
        return ['uuid'];
    }

    protected function casts(): array
    {
        return [
            'estado_desde' => EstadoOrden::class,
            'estado_hacia' => EstadoOrden::class,
            'created_at' => 'immutable_datetime',
        ];
    }
}
