<?php

declare(strict_types=1);

namespace App\Modules\Tramites\Domain\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Un vendedor pide que se finalice un trámite (§6.3). Se resuelve solo cuando administración registra la aprobación.
 *
 * @property int $id
 * @property string $uuid
 * @property int $tramite_id
 * @property int $pedido_por
 * @property string|null $motivo
 * @property CarbonImmutable|null $resuelto_at
 * @property int|null $resuelto_por
 * @property CarbonImmutable $created_at
 * @property-read Tramite $tramite
 */
final class PedidoUrgente extends Model
{
    use HasUuids;

    protected $table = 'pedidos_urgentes_tramite';

    protected $guarded = ['id'];

    /** @return list<string> */
    public function uniqueIds(): array
    {
        return ['uuid'];
    }

    /** @return BelongsTo<Tramite, $this> */
    public function tramite(): BelongsTo
    {
        return $this->belongsTo(Tramite::class);
    }

    protected function casts(): array
    {
        return ['resuelto_at' => 'immutable_datetime', 'created_at' => 'immutable_datetime'];
    }
}
