<?php

declare(strict_types=1);

namespace App\Modules\Ordenes\Domain\Models;

use App\Modules\Ordenes\Domain\Enums\EstadoAjusteDeStock;
use App\Modules\Ordenes\Domain\Enums\MotivoRechazo;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

/**
 * El rechazo de una orden, con su motivo obligatorio (§6.5). `autorizacion_uuid`: el pedido del ajuste de stock.
 *
 * @property int $id
 * @property string $uuid
 * @property int $orden_id
 * @property MotivoRechazo $motivo
 * @property string|null $comentario
 * @property int|null $archivo_id
 * @property bool $corrige_stock
 * @property EstadoAjusteDeStock|null $ajuste
 * @property string|null $autorizacion_uuid
 * @property CarbonImmutable $created_at
 * @property int|null $created_by
 */
final class RechazoOrden extends Model
{
    use HasUuids;

    public const UPDATED_AT = null;

    protected $table = 'rechazos_orden';

    protected $guarded = ['id'];

    /** @return list<string> */
    public function uniqueIds(): array
    {
        return ['uuid'];
    }

    protected function casts(): array
    {
        return [
            'motivo' => MotivoRechazo::class,
            'ajuste' => EstadoAjusteDeStock::class,
            'corrige_stock' => 'boolean',
            'created_at' => 'immutable_datetime',
        ];
    }
}
