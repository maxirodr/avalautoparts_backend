<?php

declare(strict_types=1);

namespace App\Modules\Tramites\Domain\Models;

use App\Modules\Tramites\Domain\Enums\CircuitoBaja;
use App\Modules\Tramites\Domain\Enums\SemaforoTramite;
use App\Modules\Tramites\Domain\Enums\TramiteEstado;
use Carbon\CarbonImmutable;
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
 * @property TramiteEstado $estado
 * @property-read SemaforoTramite $semaforo
 * @property CarbonImmutable $estado_desde_at
 * @property CarbonImmutable|null $documentacion_en_bahia_at
 * @property CarbonImmutable|null $vehiculo_recibido_at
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

    protected function casts(): array
    {
        return [
            'circuito' => CircuitoBaja::class,
            'estado' => TramiteEstado::class,
            'semaforo' => SemaforoTramite::class,
            'estado_desde_at' => 'immutable_datetime',
            'documentacion_en_bahia_at' => 'immutable_datetime',
            'vehiculo_recibido_at' => 'immutable_datetime',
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
