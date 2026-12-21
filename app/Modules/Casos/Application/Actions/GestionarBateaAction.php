<?php

declare(strict_types=1);

namespace App\Modules\Casos\Application\Actions;

use App\Modules\Casos\Application\Data\ViajeData;
use App\Modules\Casos\Application\Services\RecorridoDelCaso;
use App\Modules\Casos\Domain\Models\Batea;
use App\Modules\Casos\Domain\Models\Caso;
use App\Modules\Casos\Domain\Models\TramoTraslado;
use App\Modules\Casos\Domain\Rules\ProrrateoBatea;
use App\Shared\Exceptions\ReglaDeNegocioException;
use App\Shared\Secuencias\Secuencias;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\DB;

/**
 * Armar una batea es elegir varios vehículos y moverlos juntos (§6.1): el viaje se registra una sola vez y el costo del
 * camión se reparte en partes iguales. Cada vehículo conserva su propio traslado, con este tramo adentro.
 */
final readonly class GestionarBateaAction
{
    private const string SECUENCIA = 'batea';

    public function __construct(
        private RecorridoDelCaso $recorrido,
        private Secuencias $secuencias,
    ) {}

    /** @param  non-empty-list<string>  $casosUuid */
    public function armar(array $casosUuid, string $origen, string $destino, ViajeData $viaje, int $actorId): Batea
    {
        return DB::transaction(function () use ($casosUuid, $origen, $destino, $viaje, $actorId): Batea {
            $casos = Caso::query()->with('vehiculo')->whereIn('uuid', $casosUuid)->orderBy('id')->lockForUpdate()->get();

            if ($casos->count() !== count(array_unique($casosUuid))) {
                throw (new ModelNotFoundException)->setModel(Caso::class);
            }

            $batea = Batea::query()->create([
                'numero' => $this->secuencias->siguiente(self::SECUENCIA),
                'transporte_id' => RecorridoDelCaso::transporteId($viaje),
                'chofer' => $viaje->chofer,
                'costo_total' => $viaje->costo,
                'unidades' => $casos->count(),
                'origen_ubicacion_uuid' => $origen,
                'destino_ubicacion_uuid' => $destino,
                'comentario' => $viaje->comentario,
                'created_by' => $actorId,
                'updated_by' => $actorId,
            ]);

            foreach ($casos as $caso) {
                $this->subir($caso, $batea, $viaje, $actorId);
            }

            $this->repartir($batea);

            return $batea;
        });
    }

    /** Corregir el camión o el costo (se reparte de nuevo) y cargar el número del talonario y el COT. */
    public function corregir(string $uuid, ViajeData $viaje, ?string $remito, ?string $cot, int $actorId): Batea
    {
        return $this->con($uuid, function (Batea $batea) use ($viaje, $remito, $cot, $actorId): void {
            self::exigirVigente($batea);
            $batea->update([
                'transporte_id' => RecorridoDelCaso::transporteId($viaje),
                'chofer' => $viaje->chofer,
                'costo_total' => $viaje->costo,
                'comentario' => $viaje->comentario,
                'remito_talonario' => $remito,
                'cot' => $cot,
                'updated_by' => $actorId,
            ]);
            $batea->tramos()->update([
                'transporte_id' => $batea->transporte_id, 'grua_propia' => $viaje->gruaPropia, 'chofer' => $viaje->chofer, 'updated_by' => $actorId,
            ]);
            $this->repartir($batea);
        });
    }

    public function salida(string $uuid, CarbonImmutable $cuando, int $actorId): Batea
    {
        return $this->con($uuid, function (Batea $batea) use ($cuando, $actorId): void {
            if ($batea->salida_at !== null) {
                return;
            }

            self::exigirVigente($batea);

            foreach ($batea->tramos as $tramo) {
                $this->recorrido->registrarSalida($tramo, $cuando, $actorId);
            }

            $batea->update(['salida_at' => $cuando, 'updated_by' => $actorId]);
        });
    }

    public function cancelar(string $uuid, int $actorId): Batea
    {
        return $this->con($uuid, function (Batea $batea) use ($actorId): void {
            if ($batea->cancelado_at !== null) {
                return;
            }

            foreach ($batea->tramos as $tramo) {
                $this->recorrido->cancelarTramo($tramo, $actorId);
            }

            $batea->update(['cancelado_at' => now(), 'updated_by' => $actorId]);
        });
    }

    public function llegada(string $uuid, CarbonImmutable $cuando, int $actorId): Batea
    {
        return $this->con($uuid, function (Batea $batea) use ($cuando, $actorId): void {
            if ($batea->llegada_at !== null) {
                return;
            }

            foreach ($batea->tramos as $tramo) {
                $this->recorrido->registrarLlegada($tramo, $cuando, $actorId);
            }

            $batea->update(['llegada_at' => $cuando, 'updated_by' => $actorId]);
        });
    }

    private function subir(Caso $caso, Batea $batea, ViajeData $viaje, int $actorId): void
    {
        $traslado = $this->recorrido->abierto($caso);

        if ($traslado !== null) {
            $ultimo = $this->recorrido->ultimoTramo($traslado);

            if ($ultimo === null || $ultimo->llegada_at === null || $ultimo->destino_ubicacion_uuid !== $batea->origen_ubicacion_uuid) {
                throw new ReglaDeNegocioException(
                    'vehiculo_en_otro_lugar',
                    'El vehículo '.RecorridoDelCaso::nombre($caso).' tiene un traslado en curso y no está en el lugar de salida.',
                );
            }
        }

        $traslado ??= $this->recorrido->emitir($caso, $batea->origen_ubicacion_uuid, $batea->destino_ubicacion_uuid, $viaje->comentario, $actorId);
        $this->recorrido->agregarTramo($traslado, $batea->destino_ubicacion_uuid, $viaje, $actorId, $batea);
    }

    private static function exigirVigente(Batea $batea): void
    {
        if ($batea->cancelado_at !== null) {
            throw new ReglaDeNegocioException('batea_cancelada', 'Esa batea está cancelada.');
        }
    }

    private function repartir(Batea $batea): void
    {
        $tramos = TramoTraslado::query()->where('batea_id', $batea->id)->orderBy('id')->get();
        $partes = $batea->costo_total === null ? null : ProrrateoBatea::entre($batea->costo_total, $tramos->count());

        foreach ($tramos->values() as $i => $tramo) {
            $tramo->update(['costo' => $partes[$i] ?? null]);
        }
    }

    /** @param  callable(Batea): void  $hacer */
    private function con(string $uuid, callable $hacer): Batea
    {
        return DB::transaction(static function () use ($uuid, $hacer): Batea {
            $batea = Batea::query()->where('uuid', $uuid)->lockForUpdate()->firstOrFail();
            $hacer($batea);

            return $batea;
        });
    }
}
