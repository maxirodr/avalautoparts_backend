<?php

declare(strict_types=1);

namespace App\Modules\Tramites\Domain\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Cómo escribe el ente una pieza en sus planillas cuando no coincide con el nombre del catálogo
 * (ADR-009 §5). `alias` se guarda normalizado (DescripcionPieza::normalizada()).
 *
 * @property int $id
 * @property int $pieza_catalogo_id
 * @property string $alias
 */
final class PiezaCatalogoAlias extends Model
{
    protected $table = 'pieza_catalogo_alias';

    /** @var list<string> */
    protected $fillable = ['pieza_catalogo_id', 'alias'];

    /** @return BelongsTo<PiezaCatalogo, $this> */
    public function piezaCatalogo(): BelongsTo
    {
        return $this->belongsTo(PiezaCatalogo::class);
    }
}
