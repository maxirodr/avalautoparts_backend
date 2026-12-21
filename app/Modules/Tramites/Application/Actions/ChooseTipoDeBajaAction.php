<?php

declare(strict_types=1);

namespace App\Modules\Tramites\Application\Actions;

use App\Modules\Casos\Contracts\CasoBloqueos;
use App\Modules\Casos\Contracts\CasoLookup;
use App\Modules\Casos\Contracts\PiezasPedidasDelCaso;
use App\Modules\Casos\Contracts\ViajeDelVehiculo;
use App\Modules\Tramites\Domain\Enums\CircuitoBaja;
use App\Modules\Tramites\Domain\Models\BajaPorDefinir;
use App\Modules\Tramites\Domain\Models\Tramite;
use App\Shared\Auth\Actor;
use App\Shared\Exceptions\ReglaDeNegocioException;
use Illuminate\Support\Facades\DB;

/**
 * Administración elige con qué tipo de baja vuelve un 08 (§6.3, §6.11) y ahí nace su trámite, igual que el de
 * cualquier caso. El vehículo pudo haber llegado antes: el trámite nace sabiéndolo. Repetir la misma elección
 * devuelve el trámite; para cambiarla está el cambio de circuito del trámite.
 */
final readonly class ChooseTipoDeBajaAction
{
    public function __construct(
        private CasoLookup $casos,
        private CasoBloqueos $bloqueos,
        private PiezasPedidasDelCaso $pedidas,
        private ViajeDelVehiculo $viaje,
        private OpenTramiteAction $abrir,
    ) {}

    public function execute(string $casoUuid, CircuitoBaja $circuito, Actor $actor): Tramite
    {
        return DB::transaction(function () use ($casoUuid, $circuito, $actor): Tramite {
            $casoId = $this->casos->porUuid($casoUuid)?->id;
            $pendiente = BajaPorDefinir::query()->where('caso_id', $casoId)->lockForUpdate()->first()
                ?? throw new ReglaDeNegocioException('caso_sin_baja_por_definir', 'Ese vehículo no está esperando que se elija el tipo de baja.');

            if ($pendiente->tramite_id !== null) {
                $tramite = Tramite::query()->findOrFail($pendiente->tramite_id);

                return $tramite->circuito === $circuito ? $tramite
                    : throw new ReglaDeNegocioException('tipo_de_baja_ya_elegido', 'El tipo de baja ya se eligió. Si hay que cambiarlo, se cambia desde el trámite.');
            }

            if ($this->bloqueos->estaAnulado($pendiente->caso_id)) {
                throw new ReglaDeNegocioException('caso_anulado', 'El caso está anulado.');
            }

            $tramite = $this->abrir->conCircuito($pendiente->caso_id, $circuito, $this->pedidas->de($pendiente->caso_id), $actor->userId());
            $tramite->update([
                'en_camino_at' => $this->viaje->salio($pendiente->caso_id)?->utc(),
                'vehiculo_recibido_at' => $this->viaje->llego($pendiente->caso_id)?->utc(),
            ]);
            $pendiente->update(['tramite_id' => $tramite->id, 'updated_by' => $actor->userId()]);

            return $tramite;
        });
    }
}
