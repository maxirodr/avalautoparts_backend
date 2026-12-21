<?php

declare(strict_types=1);

namespace App\Modules\Tramites\Domain\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * Un período en que Aval pide, o no, una pieza (§6.3). `hasta` no se incluye.
 *
 * @property int $id
 * @property int $pieza_catalogo_id
 * @property bool $pedida
 * @property CarbonImmutable $desde
 * @property CarbonImmutable|null $hasta
 */
final class PiezaCatalogoVigencia extends Model
{
    protected $table = 'piezas_catalogo_vigencias';

    protected $guarded = ['id'];

    /** @param  Builder<self>  $consulta */
    public function scopeDelDia(Builder $consulta, string $dia): void
    {
        $consulta->where('desde', '<=', $dia)->where(static fn (Builder $q): Builder => $q->whereNull('hasta')->orWhere('hasta', '>', $dia));
    }

    protected function casts(): array
    {
        return ['pedida' => 'boolean', 'desde' => 'immutable_date', 'hasta' => 'immutable_date'];
    }
}
