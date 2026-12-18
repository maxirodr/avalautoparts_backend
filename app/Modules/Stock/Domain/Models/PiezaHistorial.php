<?php

declare(strict_types=1);

namespace App\Modules\Stock\Domain\Models;

use App\Modules\Stock\Domain\Enums\MaquinaPieza;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use LogicException;

/**
 * Todo lo que le pasó a la pieza (§6.4, ficha). Solo inserción: no se edita ni se borra.
 *
 * @property int $id
 * @property string $uuid
 * @property int $pieza_id
 * @property MaquinaPieza $maquina
 * @property string|null $desde
 * @property string $hacia
 * @property string|null $motivo
 * @property string|null $referencia_tipo
 * @property string|null $referencia_id
 * @property CarbonImmutable $created_at
 * @property int|null $created_by
 */
final class PiezaHistorial extends Model
{
    use HasUuids;

    public const UPDATED_AT = null;

    protected $table = 'piezas_historial';

    protected $guarded = ['id'];

    protected static function booted(): void
    {
        self::updating(fn (): never => throw new LogicException('La historia de la pieza no se edita.'));
        self::deleting(fn (): never => throw new LogicException('La historia de la pieza no se borra.'));
    }

    /** @return list<string> */
    public function uniqueIds(): array
    {
        return ['uuid'];
    }

    protected function casts(): array
    {
        return ['maquina' => MaquinaPieza::class, 'created_at' => 'immutable_datetime'];
    }
}
