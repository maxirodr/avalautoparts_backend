<?php

declare(strict_types=1);

namespace App\Modules\Casos\Application\Services;

use App\Modules\Casos\Application\Data\ViajeData;
use App\Modules\Casos\Domain\Enums\EstadoTraslado;
use App\Modules\Casos\Domain\Enums\TipoHito;
use App\Modules\Casos\Domain\Models\Batea;
use App\Modules\Casos\Domain\Models\Caso;
use App\Modules\Casos\Domain\Models\TramoTraslado;
use App\Modules\Casos\Domain\Models\Transporte;
use App\Modules\Casos\Domain\Models\Traslado;
use App\Modules\Casos\Events\TramoIniciado;
use App\Modules\Casos\Events\TramoTerminado;
use App\Shared\Exceptions\ReglaDeNegocioException;
use App\Shared\Secuencias\Secuencias;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Events\Dispatcher;

/**
 * El recorrido del vehículo tramo por tramo (§6.1), dentro de la transacción de quien llama. Lo comparten el traslado
 * suelto y la batea: un vehículo tiene un solo viaje abierto y no empieza un tramo sin haber terminado el anterior.
 */
final readonly class RecorridoDelCaso
{
    private const string SECUENCIA = 'orden_traslado';

    public function __construct(
        private Secuencias $secuencias,
        private HitosDelCaso $hitos,
        private Dispatcher $eventos,
    ) {}

    public function abierto(Caso $caso): ?Traslado
    {
        return Traslado::query()->with('tramos')->where('caso_id', $caso->id)
            ->whereIn('estado', EstadoTraslado::abiertos())->lockForUpdate()->first();
    }

    /** Emite la orden de traslado con su número. */
    public function emitir(Caso $caso, string $origen, string $destino, ?string $comentario, int $actorId): Traslado
    {
        if (! $caso->estado->esDeTrabajo()) {
            throw new ReglaDeNegocioException('caso_cerrado', 'El caso ya no está en curso: no se lo puede trasladar.');
        }

        if ($this->abierto($caso) !== null) {
            throw new ReglaDeNegocioException('traslado_abierto', 'El vehículo '.self::nombre($caso).' ya tiene un traslado en curso.');
        }

        if ($origen === $destino) {
            throw new ReglaDeNegocioException('mismo_lugar', 'El origen y el destino no pueden ser el mismo lugar.');
        }

        return Traslado::query()->create([
            'caso_id' => $caso->id,
            'numero_orden' => $this->secuencias->siguiente(self::SECUENCIA),
            'estado' => EstadoTraslado::Pedido,
            'origen_ubicacion_uuid' => $origen,
            'destino_ubicacion_uuid' => $destino,
            'emitida_at' => now(),
            'comentario' => $comentario,
            'created_by' => $actorId,
            'updated_by' => $actorId,
        ]);
    }

    /** El tramo siguiente sale de donde terminó el anterior. */
    public function agregarTramo(Traslado $traslado, string $destino, ViajeData $viaje, int $actorId, ?Batea $batea = null): TramoTraslado
    {
        $ultimo = $this->ultimoTramo($traslado);
        $origen = $ultimo === null ? $traslado->origen_ubicacion_uuid : $ultimo->destino_ubicacion_uuid;

        if (! in_array($traslado->estado->value, EstadoTraslado::abiertos(), true)) {
            throw new ReglaDeNegocioException('traslado_cerrado', 'Ese traslado ya terminó.');
        }

        if ($ultimo !== null && $ultimo->llegada_at === null) {
            throw new ReglaDeNegocioException('tramo_abierto', 'Primero registrá la llegada del tramo anterior.');
        }

        if ($origen === $destino) {
            throw new ReglaDeNegocioException('mismo_lugar', 'El vehículo ya está en ese lugar.');
        }

        return TramoTraslado::query()->create([
            'traslado_id' => $traslado->id,
            'orden' => (int) TramoTraslado::query()->where('traslado_id', $traslado->id)->max('orden') + 1,
            'batea_id' => $batea?->id,
            'origen_ubicacion_uuid' => $origen,
            'destino_ubicacion_uuid' => $destino,
            'transporte_id' => self::transporteId($viaje),
            'grua_propia' => $viaje->gruaPropia,
            'chofer' => $viaje->chofer,
            'costo' => $viaje->costo,
            'comentario' => $viaje->comentario,
            'created_by' => $actorId,
            'updated_by' => $actorId,
        ]);
    }

    public function registrarSalida(TramoTraslado $tramo, CarbonImmutable $cuando, int $actorId): void
    {
        if ($tramo->salida_at !== null) {
            return;
        }

        $traslado = $tramo->traslado;
        $caso = $traslado->caso;
        $anterior = TramoTraslado::query()->where('traslado_id', $traslado->id)->whereNull('cancelado_at')
            ->where('orden', '<', $tramo->orden)->orderByDesc('orden')->first();

        if (! $caso->estado->esDeTrabajo() || $tramo->cancelado_at !== null) {
            throw new ReglaDeNegocioException('traslado_cerrado', 'Ese traslado ya no está en curso.');
        }

        if ($anterior?->llegada_at !== null && $cuando->lessThan($anterior->llegada_at)) {
            throw new ReglaDeNegocioException('fecha_invalida', 'La salida no puede ser anterior a la llegada del tramo anterior.');
        }

        $tramo->update(['salida_at' => $cuando, 'updated_by' => $actorId]);

        if ($traslado->estado === EstadoTraslado::Pedido) {
            $traslado->update(['estado' => EstadoTraslado::EnCurso, 'updated_by' => $actorId]);
            $this->hitos->registrar($caso, TipoHito::Traslado, $cuando, null, $actorId);
        }

        $this->eventos->dispatch(new TramoIniciado(
            $caso->id, $caso->uuid, $tramo->uuid, $tramo->origen_ubicacion_uuid, $tramo->destino_ubicacion_uuid, $cuando, $actorId,
        ));
    }

    public function registrarLlegada(TramoTraslado $tramo, CarbonImmutable $cuando, ?int $actorId): void
    {
        if ($tramo->llegada_at !== null) {
            return;
        }

        if ($tramo->salida_at === null) {
            throw new ReglaDeNegocioException('tramo_sin_salida', 'Primero registrá la salida.');
        }

        if ($cuando->lessThan($tramo->salida_at)) {
            throw new ReglaDeNegocioException('fecha_invalida', 'La llegada no puede ser anterior a la salida.');
        }

        $tramo->update(['llegada_at' => $cuando, 'updated_by' => $actorId]);
        $traslado = $tramo->traslado;

        if ($tramo->destino_ubicacion_uuid === $traslado->destino_ubicacion_uuid) {
            $traslado->update(['estado' => EstadoTraslado::Completado, 'updated_by' => $actorId]);
        }

        $this->eventos->dispatch(new TramoTerminado(
            $traslado->caso_id, $traslado->caso->uuid, $tramo->uuid, $tramo->destino_ubicacion_uuid, $cuando, $actorId,
        ));
    }

    /** Lo recibieron en el predio: si venía en viaje, ese tramo terminó. La batea termina cuando llegaron todos. */
    public function terminarElTramoEnViaje(Caso $caso, CarbonImmutable $cuando, ?int $actorId): void
    {
        $traslado = $this->abierto($caso);
        $tramo = $traslado === null ? null : $this->ultimoTramo($traslado);

        if ($tramo === null || $tramo->salida_at === null || $tramo->llegada_at !== null) {
            return;
        }

        $this->registrarLlegada($tramo, $cuando, $actorId);

        if ($tramo->batea_id !== null && ! TramoTraslado::query()->where('batea_id', $tramo->batea_id)->whereNull('llegada_at')->exists()) {
            Batea::query()->whereKey($tramo->batea_id)->update(['llegada_at' => $cuando, 'updated_by' => $actorId]);
        }
    }

    /** Solo lo que todavía no salió. Si era el único tramo, se cancela el traslado; el número de orden no se reutiliza. */
    public function cancelarTramo(TramoTraslado $tramo, int $actorId): void
    {
        if ($tramo->cancelado_at !== null) {
            return;
        }

        if ($tramo->salida_at !== null) {
            throw new ReglaDeNegocioException('traslado_en_curso', 'El vehículo ya salió: no se puede cancelar.');
        }

        $tramo->update(['cancelado_at' => now(), 'updated_by' => $actorId]);

        if ($this->ultimoTramo($tramo->traslado) === null) {
            $tramo->traslado->update(['estado' => EstadoTraslado::Cancelado, 'updated_by' => $actorId]);
        }
    }

    public function ultimoTramo(Traslado $traslado): ?TramoTraslado
    {
        return TramoTraslado::query()->where('traslado_id', $traslado->id)->whereNull('cancelado_at')->orderByDesc('orden')->first();
    }

    public static function transporteId(ViajeData $viaje): ?int
    {
        return $viaje->transporteUuid === null ? null : Transporte::query()->where('uuid', $viaje->transporteUuid)->firstOrFail()->id;
    }

    /** Cómo se nombra el vehículo en un mensaje: por su RP, o por su dominio si todavía no lo tiene. */
    public static function nombre(Caso $caso): string
    {
        return $caso->rp !== null ? "RP {$caso->rp}" : ($caso->vehiculo->dominio ?? 'por identificar');
    }
}
