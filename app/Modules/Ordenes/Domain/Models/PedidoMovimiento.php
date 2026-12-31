<?php

declare(strict_types=1);

namespace App\Modules\Ordenes\Domain\Models;

use App\Modules\Ordenes\Domain\Enums\AreaDesarme;
use App\Modules\Ordenes\Domain\Enums\EstadoPedidoMovimiento;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

/**
 * Lo que las órdenes le piden al equipo de grúas (§6.5): llevar el vehículo adonde se hace ese desarme. Del vehículo
 * partido se pide mover una parte (`estructura_id`): el chasis o la cabina (§6.4, D-281).
 *
 * @property int $id
 * @property string $uuid
 * @property int $caso_id
 * @property int|null $estructura_id
 * @property AreaDesarme $area
 * @property EstadoPedidoMovimiento $estado
 * @property int $origen_ubicacion_id
 * @property int|null $destino_ubicacion_id
 * @property int|null $responsable_id
 * @property CarbonImmutable|null $tomado_at
 * @property CarbonImmutable|null $cerrado_at
 * @property int|null $cerrado_por
 * @property CarbonImmutable $created_at
 * @property CarbonImmutable $updated_at
 * @property int|null $created_by
 */
final class PedidoMovimiento extends Model
{
    use HasUuids;

    protected $table = 'pedidos_movimiento';

    protected $guarded = ['id', 'abierto_clave'];

    /** @return list<string> */
    public function uniqueIds(): array
    {
        return ['uuid'];
    }

    protected function casts(): array
    {
        return [
            'area' => AreaDesarme::class,
            'estado' => EstadoPedidoMovimiento::class,
            'tomado_at' => 'immutable_datetime',
            'cerrado_at' => 'immutable_datetime',
            'created_at' => 'immutable_datetime',
            'updated_at' => 'immutable_datetime',
        ];
    }
}
