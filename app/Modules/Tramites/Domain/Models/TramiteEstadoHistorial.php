<?php

declare(strict_types=1);

namespace App\Modules\Tramites\Domain\Models;

use App\Modules\Tramites\Domain\Enums\TramiteEstado;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;

/**
 * Cada paso del trámite, con quién y cuándo. Solo se agrega.
 *
 * @property int $id
 * @property int $tramite_id
 * @property TramiteEstado|null $estado_desde
 * @property TramiteEstado $estado_hacia
 * @property string|null $motivo
 * @property CarbonImmutable $created_at
 * @property int|null $created_by
 */
final class TramiteEstadoHistorial extends Model
{
    public const null UPDATED_AT = null;

    protected $table = 'tramites_estados_historial';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['estado_desde' => TramiteEstado::class, 'estado_hacia' => TramiteEstado::class, 'created_at' => 'immutable_datetime'];
    }
}
