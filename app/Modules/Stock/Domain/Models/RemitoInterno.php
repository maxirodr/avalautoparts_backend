<?php

declare(strict_types=1);

namespace App\Modules\Stock\Domain\Models;

use App\Modules\Stock\Domain\Enums\EstadoRemito;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * El remito interno que sale solo al mover piezas entre ubicaciones (§6.4), listo para el libro de actas (§6.9).
 *
 * @property int $id
 * @property string $uuid
 * @property int|null $numero
 * @property int $origen_ubicacion_id
 * @property int $destino_ubicacion_id
 * @property EstadoRemito $estado
 * @property CarbonImmutable|null $despachado_at
 * @property int|null $despachado_por
 * @property CarbonImmutable|null $recibido_at
 * @property int|null $recibido_por
 * @property int|null $created_by
 * @property CarbonImmutable $created_at
 * @property-read Collection<int, RemitoInternoLinea> $lineas
 */
final class RemitoInterno extends Model
{
    use HasUuids;

    protected $table = 'remitos_internos';

    protected $guarded = ['id'];

    /** @return list<string> */
    public function uniqueIds(): array
    {
        return ['uuid'];
    }

    /** @return HasMany<RemitoInternoLinea, $this> */
    public function lineas(): HasMany
    {
        return $this->hasMany(RemitoInternoLinea::class)->orderBy('id');
    }

    /** Como lo escriben en el libro: RI-0418. */
    public function etiqueta(): string
    {
        return $this->numero === null ? 'En preparación' : 'RI-'.str_pad((string) $this->numero, 4, '0', STR_PAD_LEFT);
    }

    protected function casts(): array
    {
        return [
            'numero' => 'integer',
            'estado' => EstadoRemito::class,
            'despachado_at' => 'immutable_datetime',
            'recibido_at' => 'immutable_datetime',
            'created_at' => 'immutable_datetime',
            'updated_at' => 'immutable_datetime',
        ];
    }
}
