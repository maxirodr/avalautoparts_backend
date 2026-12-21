<?php

declare(strict_types=1);

namespace App\Modules\Casos\Application\Actions;

use App\Modules\Casos\Application\Data\ViajeData;
use App\Modules\Casos\Application\Services\RecorridoDelCaso;
use App\Modules\Casos\Domain\Models\Caso;
use App\Modules\Casos\Domain\Models\TramoTraslado;
use App\Modules\Casos\Domain\Models\Traslado;
use App\Shared\Exceptions\ReglaDeNegocioException;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/** El traslado de un vehículo suelto (§6.1): emitir la orden, sus tramos, la salida, la llegada y cancelarlo. */
final readonly class GestionarTrasladoAction
{
    public function __construct(private RecorridoDelCaso $recorrido) {}

    /** `$primeraParada`: si va directo, es el destino. */
    public function emitir(string $casoUuid, string $origen, string $destino, ?string $primeraParada, ViajeData $viaje, int $actorId): Traslado
    {
        return DB::transaction(function () use ($casoUuid, $origen, $destino, $primeraParada, $viaje, $actorId): Traslado {
            $caso = Caso::query()->where('uuid', $casoUuid)->lockForUpdate()->firstOrFail();
            $traslado = $this->recorrido->emitir($caso, $origen, $destino, $viaje->comentario, $actorId);
            $this->recorrido->agregarTramo($traslado, $primeraParada ?? $destino, $viaje, $actorId);

            return $traslado;
        });
    }

    public function agregarTramo(string $trasladoUuid, string $destino, ViajeData $viaje, int $actorId): Traslado
    {
        return $this->con($trasladoUuid, function (Traslado $traslado) use ($destino, $viaje, $actorId): void {
            $this->recorrido->agregarTramo($traslado, $destino, $viaje, $actorId);
        });
    }

    /** Corregir quién lo lleva, el costo o el comentario. Lo que viaja en batea se corrige en la batea. */
    public function corregirTramo(string $tramoUuid, ViajeData $viaje, int $actorId): Traslado
    {
        return $this->conTramo($tramoUuid, static function (TramoTraslado $tramo) use ($viaje, $actorId): void {
            $tramo->update([
                'transporte_id' => RecorridoDelCaso::transporteId($viaje),
                'grua_propia' => $viaje->gruaPropia,
                'chofer' => $viaje->chofer,
                'costo' => $viaje->costo,
                'comentario' => $viaje->comentario,
                'updated_by' => $actorId,
            ]);
        });
    }

    public function salida(string $tramoUuid, CarbonImmutable $cuando, int $actorId): Traslado
    {
        return $this->conTramo($tramoUuid, fn (TramoTraslado $t) => $this->recorrido->registrarSalida($t, $cuando, $actorId));
    }

    public function llegada(string $tramoUuid, CarbonImmutable $cuando, int $actorId): Traslado
    {
        return $this->conTramo($tramoUuid, fn (TramoTraslado $t) => $this->recorrido->registrarLlegada($t, $cuando, $actorId));
    }

    public function cancelar(string $tramoUuid, int $actorId): Traslado
    {
        return $this->conTramo($tramoUuid, fn (TramoTraslado $t) => $this->recorrido->cancelarTramo($t, $actorId));
    }

    /** @param  callable(Traslado): void  $hacer */
    private function con(string $uuid, callable $hacer): Traslado
    {
        return DB::transaction(static function () use ($uuid, $hacer): Traslado {
            $traslado = Traslado::query()->where('uuid', $uuid)->lockForUpdate()->firstOrFail();
            $hacer($traslado);

            return $traslado;
        });
    }

    /** @param  callable(TramoTraslado): void  $hacer */
    private function conTramo(string $uuid, callable $hacer): Traslado
    {
        return DB::transaction(static function () use ($uuid, $hacer): Traslado {
            $tramo = TramoTraslado::query()->where('uuid', $uuid)->lockForUpdate()->firstOrFail();

            if ($tramo->batea_id !== null) {
                throw new ReglaDeNegocioException('viaja_en_batea', 'Este vehículo viaja en una batea: registralo en la batea.');
            }

            $hacer($tramo);

            return $tramo->traslado->refresh();
        });
    }
}
