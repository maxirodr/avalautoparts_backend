<?php

declare(strict_types=1);

namespace App\Modules\Tramites\Domain\Models;

use App\Modules\Tramites\Domain\Enums\MotivoReenvio;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Un reiterativo (§6.3): el trámite se quedó parado y hay que volver a mandar la planilla. `enviado_at` null =
 * propuesto, esperando que una persona lo confirme.
 *
 * @property int $id
 * @property string $uuid
 * @property int $tramite_id
 * @property int $numero
 * @property MotivoReenvio $motivo
 * @property CarbonImmutable $detectado_at
 * @property int|null $confirmado_por
 * @property CarbonImmutable|null $confirmado_at
 * @property CarbonImmutable|null $enviado_at
 * @property int|null $documento_caso_id
 * @property-read Tramite $tramite
 */
final class ReenvioTramite extends Model
{
    use HasUuids;

    protected $table = 'reenvios_tramite';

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
        return [
            'motivo' => MotivoReenvio::class,
            'detectado_at' => 'immutable_datetime',
            'confirmado_at' => 'immutable_datetime',
            'enviado_at' => 'immutable_datetime',
        ];
    }
}
