<?php

declare(strict_types=1);

namespace App\Modules\Tramites\Domain\Models;

use App\Modules\Tramites\Domain\Enums\CircuitoBaja;
use App\Modules\Tramites\Domain\Enums\EnvioReiterativo;
use App\Modules\Tramites\Domain\Enums\SemaforoTramite;
use App\Modules\Tramites\Domain\Enums\TramiteEstado;
use App\Shared\Calendario\CalendarioHabil;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * La baja de un vehículo ante el ente (§6.3), una por caso. El estado lo cambia solo `CambioDeEstadoTramite`;
 * el semáforo lo calcula la base.
 *
 * @property int $id
 * @property string $uuid
 * @property int $caso_id
 * @property CircuitoBaja $circuito
 * @property string|null $correo_registro
 * @property TramiteEstado $estado
 * @property-read SemaforoTramite $semaforo
 * @property CarbonImmutable $estado_desde_at
 * @property CarbonImmutable|null $documentacion_en_bahia_at
 * @property CarbonImmutable|null $vehiculo_recibido_at
 * @property CarbonImmutable|null $en_camino_at
 * @property CarbonImmutable|null $caso_anulado_at
 * @property CarbonImmutable|null $anexo_ingeniero_emitido_at
 * @property CarbonImmutable|null $lista_congelada_at
 * @property int|null $lista_congelada_por
 * @property CarbonImmutable|null $enviado_at
 * @property int $reenvios
 * @property CarbonImmutable|null $finalizado_at
 * @property int|null $finalizado_por
 * @property CarbonImmutable|null $fecha_fin_tramite
 * @property CarbonImmutable|null $vence_tramite_at
 * @property int|null $plazo_dias_aplicado
 * @property string|null $rechazo_motivo
 * @property int|null $created_by
 * @property int|null $updated_by
 * @property CarbonImmutable $created_at
 * @property-read Collection<int, TramitePieza> $piezas
 */
final class Tramite extends Model
{
    use HasUuids;

    protected $table = 'tramites';

    protected $guarded = ['id'];

    /** @return list<string> */
    public function uniqueIds(): array
    {
        return ['uuid'];
    }

    /** @return HasMany<TramitePieza, $this> */
    public function piezas(): HasMany
    {
        return $this->hasMany(TramitePieza::class);
    }

    /** @return HasMany<TramiteEstadoHistorial, $this> */
    public function historial(): HasMany
    {
        return $this->hasMany(TramiteEstadoHistorial::class);
    }

    /** @return HasMany<ReenvioTramite, $this> */
    public function reenviosDeLaPlanilla(): HasMany
    {
        return $this->hasMany(ReenvioTramite::class);
    }

    /** @return HasMany<PedidoUrgente, $this> */
    public function pedidosUrgentes(): HasMany
    {
        return $this->hasMany(PedidoUrgente::class);
    }

    /**
     * Los que siguen en la bandeja: ni finalizados ni de un caso anulado.
     *
     * @param  Builder<self>  $consulta
     */
    public function scopeSinFinalizar(Builder $consulta): void
    {
        $consulta->where('tramites.estado', '<>', TramiteEstado::Finalizado)->whereNull('tramites.caso_anulado_at');
    }

    /** @param  Builder<self>  $consulta */
    public function scopeConReenvioPropuesto(Builder $consulta): void
    {
        $consulta->where('tramites.estado', TramiteEstado::Enviado)->whereHas(
            'reenviosDeLaPlanilla',
            static fn (Builder $q): Builder => $q->esperandoPersona()->whereColumn('detectado_at', '>=', 'tramites.estado_desde_at'),
        );
    }

    /** El reenvío que espera a una persona: propuesto, o que no pudo salir. El de antes de un rechazo ya no cuenta. */
    public function reenvioPropuesto(): ?ReenvioTramite
    {
        $reenvio = $this->reenvioSinSalir();

        return $reenvio?->envio_estado === EnvioReiterativo::Pendiente ? null : $reenvio;
    }

    /** El de este envío que todavía no salió: propuesto, saliendo o fallido. */
    public function reenvioSinSalir(): ?ReenvioTramite
    {
        return $this->reenviosDeLaPlanilla()->whereNull('enviado_at')->where('detectado_at', '>=', $this->estado_desde_at)->latest('id')->first();
    }

    /** Desde cuándo se espera: el envío, o el último reenvío. */
    public function ultimoEnvioAt(): CarbonImmutable
    {
        $reenviado = $this->reenviosDeLaPlanilla()->whereNotNull('enviado_at')->latest('enviado_at')->first()?->enviado_at;

        return $reenviado !== null && $reenviado->greaterThan($this->estado_desde_at) ? $reenviado : $this->estado_desde_at;
    }

    /** Negativo si ya venció; null si todavía no se sabe la fecha de fin de trámite. */
    public function diasParaVencer(): ?int
    {
        return $this->vence_tramite_at === null ? null : (int) CarbonImmutable::now(CalendarioHabil::ZONA_HORARIA)->startOfDay()
            ->diffInDays($this->vence_tramite_at->setTimezone(CalendarioHabil::ZONA_HORARIA)->startOfDay());
    }

    protected function casts(): array
    {
        return [
            'circuito' => CircuitoBaja::class,
            'estado' => TramiteEstado::class,
            'semaforo' => SemaforoTramite::class,
            'estado_desde_at' => 'immutable_datetime',
            'documentacion_en_bahia_at' => 'immutable_datetime',
            'vehiculo_recibido_at' => 'immutable_datetime',
            'en_camino_at' => 'immutable_datetime',
            'caso_anulado_at' => 'immutable_datetime',
            'anexo_ingeniero_emitido_at' => 'immutable_datetime',
            'lista_congelada_at' => 'immutable_datetime',
            'enviado_at' => 'immutable_datetime',
            'reenvios' => 'integer',
            'finalizado_at' => 'immutable_datetime',
            'fecha_fin_tramite' => 'immutable_date',
            'vence_tramite_at' => 'immutable_datetime',
            'plazo_dias_aplicado' => 'integer',
            'created_at' => 'immutable_datetime',
            'updated_at' => 'immutable_datetime',
        ];
    }
}
