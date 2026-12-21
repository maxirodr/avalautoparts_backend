<?php

declare(strict_types=1);

namespace App\Modules\Tramites\Domain\Models;

use App\Modules\Tramites\Domain\Enums\EnvioReiterativo;
use App\Modules\Tramites\Domain\Enums\MedioReenvio;
use App\Modules\Tramites\Domain\Enums\MotivoReenvio;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Un reiterativo (§6.3): el trámite se quedó parado y hay que volver a mandar la planilla. `enviado_at` null =
 * todavía no salió: propuesto, saliendo por la cola, o fallido (`envio_estado`).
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
 * @property MedioReenvio|null $medio
 * @property string|null $correo_registro
 * @property EnvioReiterativo|null $envio_estado
 * @property string|null $envio_error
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

    /** @param  Builder<self>  $consulta */
    public function scopeEsperandoPersona(Builder $consulta): void
    {
        $consulta->whereNull('enviado_at')->where(static fn (Builder $q): Builder => $q->whereNull('envio_estado')->orWhere('envio_estado', EnvioReiterativo::Fallido));
    }

    protected function casts(): array
    {
        return [
            'motivo' => MotivoReenvio::class,
            'medio' => MedioReenvio::class,
            'envio_estado' => EnvioReiterativo::class,
            'detectado_at' => 'immutable_datetime',
            'confirmado_at' => 'immutable_datetime',
            'enviado_at' => 'immutable_datetime',
        ];
    }
}
