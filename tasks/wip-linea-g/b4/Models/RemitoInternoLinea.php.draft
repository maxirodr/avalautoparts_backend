<?php

declare(strict_types=1);

namespace App\Modules\Stock\Domain\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Una pieza del remito, con lo que decía al salir (§6.4: su RP, su oblea si la tiene, su estado y el estante de origen).
 *
 * @property int $id
 * @property int $remito_interno_id
 * @property int $pieza_id
 * @property int|null $rp
 * @property string|null $descripcion
 * @property string|null $oblea_numero
 * @property string|null $estado_conservacion
 * @property string|null $origen_texto
 * @property bool|null $recibida
 * @property string|null $diferencia_motivo
 * @property CarbonImmutable $created_at
 * @property-read Pieza $pieza
 */
final class RemitoInternoLinea extends Model
{
    public const null UPDATED_AT = null;

    protected $table = 'remitos_internos_lineas';

    protected $guarded = ['id'];

    /** @return BelongsTo<Pieza, $this> */
    public function pieza(): BelongsTo
    {
        return $this->belongsTo(Pieza::class);
    }

    protected function casts(): array
    {
        return ['rp' => 'integer', 'recibida' => 'boolean', 'created_at' => 'immutable_datetime'];
    }
}
