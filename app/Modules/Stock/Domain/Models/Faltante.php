<?php

declare(strict_types=1);

namespace App\Modules\Stock\Domain\Models;

use App\Modules\Stock\Domain\Enums\EstadoFaltante;
use App\Modules\Stock\Domain\Enums\OrigenFaltante;
use App\Modules\Stock\Domain\Enums\ResolucionFaltante;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * La pieza que el sistema dice que está y no aparece (§6.4, C.4 *Control de faltantes*): con su motivo, la foto si
 * corresponde, quién la cargó y qué se hizo.
 *
 * @property int $id
 * @property string $uuid
 * @property int $pieza_id
 * @property OrigenFaltante $origen
 * @property int|null $remito_interno_id
 * @property string $motivo
 * @property int|null $archivo_id
 * @property string $el_sistema_decia
 * @property EstadoFaltante $estado
 * @property ResolucionFaltante|null $resolucion
 * @property string|null $nota
 * @property int|null $ajuste_stock_id
 * @property string|null $autorizacion_uuid el pedido de aprobación del ajuste, si nació del rechazo de una orden
 * @property CarbonImmutable|null $resuelto_at
 * @property int|null $resuelto_por
 * @property int $created_by
 * @property CarbonImmutable $created_at
 * @property CarbonImmutable $updated_at
 * @property-read Pieza $pieza
 */
final class Faltante extends Model
{
    use HasUuids;

    protected $table = 'faltantes';

    protected $guarded = ['id'];

    /** @return list<string> */
    public function uniqueIds(): array
    {
        return ['uuid'];
    }

    /** @return BelongsTo<Pieza, $this> */
    public function pieza(): BelongsTo
    {
        return $this->belongsTo(Pieza::class);
    }

    protected function casts(): array
    {
        return [
            'origen' => OrigenFaltante::class,
            'estado' => EstadoFaltante::class,
            'resolucion' => ResolucionFaltante::class,
            'resuelto_at' => 'immutable_datetime',
            'created_at' => 'immutable_datetime',
            'updated_at' => 'immutable_datetime',
        ];
    }
}
