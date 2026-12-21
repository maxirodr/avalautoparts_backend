<?php

declare(strict_types=1);

namespace App\Modules\Tramites\Domain\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Una pieza de la lista de recuperables (§6.3): la declaración jurada que Aval firma, y después el número que le dio
 * el ente. Las exigencias (número grabado, ingeniero) son la foto del catálogo al agregarla.
 *
 * @property int $id
 * @property string $uuid
 * @property int $tramite_id
 * @property int $pieza_catalogo_id
 * @property bool $recuperable
 * @property bool $congelada
 * @property bool $exige_numero_grabado
 * @property string|null $numero_grabado
 * @property bool $requiere_ingeniero
 * @property string|null $numero_etiqueta
 * @property bool $figura_en_planilla
 * @property CarbonImmutable|null $destildada_at
 * @property int|null $pieza_id
 * @property int|null $updated_by
 * @property-read PiezaCatalogo $piezaCatalogo
 */
final class TramitePieza extends Model
{
    use HasUuids;

    protected $table = 'tramite_piezas';

    protected $guarded = ['id'];

    /** @return list<string> */
    public function uniqueIds(): array
    {
        return ['uuid'];
    }

    /** @return BelongsTo<PiezaCatalogo, $this> */
    public function piezaCatalogo(): BelongsTo
    {
        return $this->belongsTo(PiezaCatalogo::class);
    }

    /** Sin ese número el ente anula la pieza: no se puede avanzar (§6.3). */
    public function faltaNumeroGrabado(): bool
    {
        return $this->recuperable && $this->exige_numero_grabado && $this->numero_grabado === null;
    }

    protected function casts(): array
    {
        return [
            'recuperable' => 'boolean',
            'congelada' => 'boolean',
            'exige_numero_grabado' => 'boolean',
            'requiere_ingeniero' => 'boolean',
            'figura_en_planilla' => 'boolean',
            'destildada_at' => 'immutable_datetime',
        ];
    }
}
