<?php

declare(strict_types=1);

namespace App\Modules\Stock\Domain\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Un código de equivalencia (§6.5): una pieza del catálogo que sirve igual en varios modelos, cada uno con su rango de años.
 *
 * @property int $id
 * @property string $uuid
 * @property string $codigo
 * @property int $pieza_catalogo_id
 * @property string|null $descripcion
 * @property CarbonImmutable $created_at
 * @property CarbonImmutable $updated_at
 * @property-read Collection<int, CodigoEquivalenciaItem> $items
 */
final class CodigoEquivalencia extends Model
{
    use HasUuids;

    protected $table = 'codigos_equivalencia';

    protected $guarded = ['id'];

    /** @return list<string> */
    public function uniqueIds(): array
    {
        return ['uuid'];
    }

    /** @return HasMany<CodigoEquivalenciaItem, $this> */
    public function items(): HasMany
    {
        return $this->hasMany(CodigoEquivalenciaItem::class, 'codigo_equivalencia_id')->orderBy('id');
    }

    protected function casts(): array
    {
        return ['created_at' => 'immutable_datetime', 'updated_at' => 'immutable_datetime'];
    }
}
