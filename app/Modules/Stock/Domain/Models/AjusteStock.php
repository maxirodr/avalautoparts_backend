<?php

declare(strict_types=1);

namespace App\Modules\Stock\Domain\Models;

use App\Modules\Stock\Domain\Enums\OrigenAjusteStock;
use App\Modules\Stock\Domain\Enums\TipoAjusteStock;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

/**
 * Un ajuste del stock (§6.4): la baja o la corrección de lugar que resuelve una diferencia. El que nace del rechazo
 * de una orden no se aplica sin la aprobación de un superior; lo hace cumplir la base (`chk_ajustes_rechazo`).
 *
 * @property int $id
 * @property string $uuid
 * @property int $pieza_id
 * @property TipoAjusteStock $tipo
 * @property string $motivo
 * @property OrigenAjusteStock $origen
 * @property int|null $autorizacion_id
 * @property CarbonImmutable|null $aplicado_at
 * @property int|null $aplicado_por
 */
final class AjusteStock extends Model
{
    use HasUuids;

    protected $table = 'ajustes_stock';

    protected $guarded = ['id'];

    /** @return list<string> */
    public function uniqueIds(): array
    {
        return ['uuid'];
    }

    protected function casts(): array
    {
        return [
            'tipo' => TipoAjusteStock::class,
            'origen' => OrigenAjusteStock::class,
            'aplicado_at' => 'immutable_datetime',
            'created_at' => 'immutable_datetime',
            'updated_at' => 'immutable_datetime',
        ];
    }
}
