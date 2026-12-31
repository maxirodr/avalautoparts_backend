<?php

declare(strict_types=1);

namespace App\Modules\Stock\Application\Actions;

use App\Modules\Casos\Contracts\CasoBloqueos;
use App\Modules\Casos\Contracts\DatosDeVehiculos;
use App\Modules\Predio\Contracts\UbicacionDeEstructuras;
use App\Modules\Stock\Application\Services\HistorialDePieza;
use App\Modules\Stock\Domain\Enums\EstadoEstructura;
use App\Modules\Stock\Domain\Enums\MaquinaPieza;
use App\Modules\Stock\Domain\Enums\SituacionPieza;
use App\Modules\Stock\Domain\Enums\TipoEstructura;
use App\Modules\Stock\Domain\Models\EstructuraVehiculo;
use App\Modules\Stock\Domain\Models\Pieza;
use App\Shared\Exceptions\ReglaDeNegocioException;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;

/**
 * Parte el vehículo en chasis y cabina (§6.4, D-281, D-288, D-307). No nace ningún vehículo ni ningún número: las
 * partes son del mismo caso y llevan su RP. La cabina solo en camioneta y camión. Cada parte arranca donde estaba
 * el vehículo y después se ubica sola. Las piezas que siguen puestas quedan en la cabina (las que se eligen, una por
 * una) o en el chasis (el resto, que se mueve con él). Partir dos veces el mismo vehículo no cambia nada.
 */
final readonly class PartirVehiculoAction
{
    public function __construct(
        private DatosDeVehiculos $vehiculos,
        private CasoBloqueos $bloqueos,
        private UbicacionDeEstructuras $ubicaciones,
        private HistorialDePieza $historial,
    ) {}

    /**
     * @param  list<string>  $piezasDeCabina  uuid de las piezas puestas que quedan en la cabina
     * @return Collection<int, EstructuraVehiculo>
     */
    public function execute(int $casoId, array $piezasDeCabina, int $actorId): Collection
    {
        try {
            return DB::transaction(fn (): Collection => $this->partir($casoId, array_values(array_unique($piezasDeCabina)), $actorId));
        } catch (UniqueConstraintViolationException) {
            // Dos personas lo partieron a la vez: gana la primera y la segunda ve lo mismo.
            return $this->partes($casoId);
        }
    }

    /**
     * @param  list<string>  $piezasDeCabina
     * @return Collection<int, EstructuraVehiculo>
     */
    private function partir(int $casoId, array $piezasDeCabina, int $actorId): Collection
    {
        $puestas = Pieza::query()->where('caso_id', $casoId)->where('situacion', SituacionPieza::Puesta)->orderBy('id')->lockForUpdate()->get();
        $partes = $this->partes($casoId);
        if ($partes->isNotEmpty()) {
            return $partes;
        }

        $tipoVehiculo = ($this->vehiculos->de([$casoId])[$casoId] ?? null)?->tipoVehiculo;
        $llevaCabina = TipoEstructura::aplicaCabina($tipoVehiculo);
        $this->controlar($casoId, $llevaCabina, $piezasDeCabina, $puestas);

        $ahora = CarbonImmutable::now();
        $crear = static fn (TipoEstructura $tipo): EstructuraVehiculo => EstructuraVehiculo::query()->create([
            'caso_id' => $casoId,
            'tipo_vehiculo' => $tipoVehiculo,
            'tipo' => $tipo,
            'estado' => EstadoEstructura::Guardada,
            'partido_at' => $ahora,
            'partido_por' => $actorId,
            'created_by' => $actorId,
            'updated_by' => $actorId,
        ]);
        $chasis = $crear(TipoEstructura::Chasis);
        $cabina = $llevaCabina ? $crear(TipoEstructura::Cabina) : null;

        $partes = [$chasis->id => TipoEstructura::Chasis->value];
        if ($cabina !== null) {
            $partes[$cabina->id] = TipoEstructura::Cabina->value;
        }
        foreach ($puestas as $pieza) {
            $parte = $cabina !== null && in_array($pieza->uuid, $piezasDeCabina, true) ? $cabina : $chasis;
            $pieza->forceFill(['estructura_id' => $parte->id, 'updated_by' => $actorId])->save();
            $this->historial->anotar($pieza, MaquinaPieza::Grupo, null, $parte->tipo->value, $actorId,
                "El vehículo se partió: quedó puesta en {$parte->tipo->enDonde()}", 'estructura', $parte->uuid);
        }
        // Al final: quien escucha el cambio de lugar (las órdenes) ya encuentra cada pieza en su parte.
        $this->ubicaciones->partir($casoId, $partes, $actorId);

        return $this->partes($casoId);
    }

    /**
     * @param  list<string>  $piezasDeCabina
     * @param  Collection<int, Pieza>  $puestas
     */
    private function controlar(int $casoId, bool $llevaCabina, array $piezasDeCabina, Collection $puestas): void
    {
        if (! $this->bloqueos->seDesarma($casoId) || $this->bloqueos->estaComplicado($casoId) || $this->bloqueos->estaAnulado($casoId)) {
            throw new ReglaDeNegocioException('vehiculo_no_se_desarma', 'Ese vehículo no se desarma (Caso Complicado, anulado o 08): no se parte.');
        }
        if ($piezasDeCabina !== [] && ! $llevaCabina) {
            throw new ReglaDeNegocioException('cabina_no_aplica', 'La cabina solo aplica a camionetas y camiones: en este vehículo las piezas puestas quedan en el chasis.');
        }
        if (array_diff($piezasDeCabina, $puestas->pluck('uuid')->all()) !== []) {
            throw new ReglaDeNegocioException('pieza_no_esta_puesta', 'Una de las piezas elegidas para la cabina ya no está puesta en ese vehículo. Volvé a abrir la lista.');
        }
    }

    /** @return Collection<int, EstructuraVehiculo> */
    private function partes(int $casoId): Collection
    {
        return EstructuraVehiculo::query()->where('caso_id', $casoId)->orderBy('id')->get();
    }
}
