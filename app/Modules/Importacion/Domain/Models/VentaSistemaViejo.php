<?php

declare(strict_types=1);

namespace App\Modules\Importacion\Domain\Models;

use App\Modules\Importacion\Domain\Enums\EstadoVentaVieja;
use App\Modules\Importacion\Domain\Enums\MotivoVentaPendiente;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

/**
 * Una venta del listado diario del sistema viejo (E1-IMP-07).
 *
 * @property int $id
 * @property string $uuid
 * @property string $clave
 * @property int $orden
 * @property string $pieza
 * @property int|null $pieza_catalogo_id
 * @property int|null $rp
 * @property string|null $oblea
 * @property EstadoVentaVieja $estado
 * @property MotivoVentaPendiente|null $motivo
 * @property int|null $pieza_id
 * @property int $primera_importacion_id
 * @property int $ultima_importacion_id
 * @property CarbonImmutable|null $resuelta_at
 * @property int|null $resuelta_por
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 */
final class VentaSistemaViejo extends Model
{
    use HasUuids;

    protected $table = 'ventas_sistema_viejo';

    protected $guarded = ['id'];

    /** @return list<string> */
    public function uniqueIds(): array
    {
        return ['uuid'];
    }

    protected function casts(): array
    {
        return [
            'orden' => 'integer',
            'pieza_catalogo_id' => 'integer',
            'rp' => 'integer',
            'estado' => EstadoVentaVieja::class,
            'motivo' => MotivoVentaPendiente::class,
            'pieza_id' => 'integer',
            'primera_importacion_id' => 'integer',
            'ultima_importacion_id' => 'integer',
            'resuelta_at' => 'immutable_datetime',
            'resuelta_por' => 'integer',
            'created_at' => 'immutable_datetime',
            'updated_at' => 'immutable_datetime',
        ];
    }
}
