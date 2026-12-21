<?php

declare(strict_types=1);

namespace App\Modules\Predio\Domain\Models;

use App\Modules\Predio\Domain\Enums\TipoDiferencia;
use Illuminate\Database\Eloquent\Model;

/**
 * Solo lo que falta o está roto respecto de las fotos del caso (§6.2). "Llegaron dos cubiertas y no cinco":
 * la cantidad es la de las que faltan (o están rotas).
 *
 * @property int $id
 * @property int $recepcion_id
 * @property int $pieza_catalogo_id
 * @property TipoDiferencia $tipo
 * @property int $cantidad
 * @property string|null $comentario
 */
final class RecepcionDiferencia extends Model
{
    public const UPDATED_AT = null;

    protected $table = 'recepciones_diferencias';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['tipo' => TipoDiferencia::class, 'cantidad' => 'integer'];
    }
}
