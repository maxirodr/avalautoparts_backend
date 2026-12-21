<?php

declare(strict_types=1);

namespace App\Modules\Tramites\Domain\Models;

use App\Modules\Tramites\Domain\Enums\TipoOblea;
use App\Shared\Archivos\Archivo;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Una compra de obleas al ente (§6.3): cuántas se compraron y cuántas llegaron, que puede ser en varias veces.
 *
 * @property int $id
 * @property string $uuid
 * @property TipoOblea $tipo
 * @property int $cantidad_comprada
 * @property CarbonImmutable $comprada_el
 * @property int|null $cantidad_llegada
 * @property CarbonImmutable|null $llegada_el la última
 * @property int|null $archivo_id
 * @property string|null $observacion
 * @property-read Archivo|null $archivo
 */
final class CompraObleas extends Model
{
    use HasUuids;

    protected $table = 'compras_obleas';

    protected $guarded = ['id'];

    /** @return list<string> */
    public function uniqueIds(): array
    {
        return ['uuid'];
    }

    /** @return BelongsTo<Archivo, $this> */
    public function archivo(): BelongsTo
    {
        return $this->belongsTo(Archivo::class);
    }

    protected function casts(): array
    {
        return ['tipo' => TipoOblea::class, 'comprada_el' => 'immutable_date', 'llegada_el' => 'immutable_date'];
    }
}
