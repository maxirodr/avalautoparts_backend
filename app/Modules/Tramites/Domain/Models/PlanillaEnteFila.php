<?php

declare(strict_types=1);

namespace App\Modules\Tramites\Domain\Models;

use App\Modules\Tramites\Domain\Enums\ResultadoFila;
use App\Shared\Obleas\NumeroOblea;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Un renglón de la planilla del ente: una pieza y su número.
 *
 * @property int $id
 * @property int $planilla_ente_id
 * @property int $numero_fila
 * @property string|null $codigo_pieza
 * @property string $descripcion
 * @property string $numero_etiqueta_original
 * @property string|null $numero_etiqueta
 * @property int|null $pieza_catalogo_id
 * @property int|null $tramite_pieza_id
 * @property int|null $pieza_id
 * @property ResultadoFila $resultado
 * @property string|null $detalle
 * @property CarbonImmutable|null $resuelta_at
 * @property int|null $resuelta_por
 * @property-read PiezaCatalogo|null $piezaCatalogo
 */
final class PlanillaEnteFila extends Model
{
    public const null UPDATED_AT = null;

    protected $table = 'planillas_ente_filas';

    protected $guarded = ['id'];

    /** @return BelongsTo<PiezaCatalogo, $this> */
    public function piezaCatalogo(): BelongsTo
    {
        return $this->belongsTo(PiezaCatalogo::class);
    }

    public function yaPasoAlStock(): bool
    {
        return $this->pieza_id !== null;
    }

    public function numero(): ?NumeroOblea
    {
        return $this->numero_etiqueta === null ? null : NumeroOblea::parse($this->numero_etiqueta);
    }

    protected function casts(): array
    {
        return ['resultado' => ResultadoFila::class, 'resuelta_at' => 'immutable_datetime', 'created_at' => 'immutable_datetime'];
    }
}
