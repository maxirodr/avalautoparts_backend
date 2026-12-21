<?php

declare(strict_types=1);

namespace App\Modules\Casos\Domain\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Un tramo del viaje: de un lugar a otro, con quién lo lleva y cuánto costó (§6.1).
 *
 * @property int $id
 * @property string $uuid
 * @property int $traslado_id
 * @property int $orden
 * @property int|null $batea_id
 * @property string $origen_ubicacion_uuid
 * @property string $destino_ubicacion_uuid
 * @property int|null $transporte_id
 * @property bool $grua_propia
 * @property string|null $chofer
 * @property int|null $costo
 * @property string|null $comentario
 * @property Carbon|null $salida_at
 * @property Carbon|null $llegada_at
 * @property Carbon|null $cancelado_at
 * @property-read Traslado $traslado
 * @property-read Batea|null $batea
 * @property-read Transporte|null $transporte
 */
final class TramoTraslado extends Model
{
    use HasUuids;

    protected $table = 'tramos_traslado';

    protected $guarded = ['id'];

    /** @return list<string> */
    public function uniqueIds(): array
    {
        return ['uuid'];
    }

    protected function casts(): array
    {
        return ['grua_propia' => 'boolean', 'costo' => 'integer', 'salida_at' => 'datetime', 'llegada_at' => 'datetime', 'cancelado_at' => 'datetime'];
    }

    /** @return BelongsTo<Traslado, $this> */
    public function traslado(): BelongsTo
    {
        return $this->belongsTo(Traslado::class);
    }

    /** @return BelongsTo<Batea, $this> */
    public function batea(): BelongsTo
    {
        return $this->belongsTo(Batea::class);
    }

    /** @return BelongsTo<Transporte, $this> */
    public function transporte(): BelongsTo
    {
        return $this->belongsTo(Transporte::class);
    }
}
