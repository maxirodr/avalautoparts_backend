<?php

declare(strict_types=1);

namespace App\Modules\Stock\Application\Actions;

use App\Modules\Stock\Application\Services\HistorialDePieza;
use App\Modules\Stock\Domain\Enums\EstadoEstructura;
use App\Modules\Stock\Domain\Enums\MaquinaPieza;
use App\Modules\Stock\Domain\Enums\SituacionPieza;
use App\Modules\Stock\Domain\Enums\TipoEstructura;
use App\Modules\Stock\Domain\Models\EstructuraVehiculo;
use App\Modules\Stock\Domain\Models\Pieza;
use App\Modules\Stock\Events\PiezaMovida;
use App\Shared\Exceptions\ReglaDeNegocioException;
use Illuminate\Support\Facades\DB;

/**
 * Corrige en qué parte del vehículo partido está puesta una pieza: chasis o cabina (§6.4, D-307). Solo entre partes
 * del mismo vehículo (la base no deja otra cosa) y solo mientras la pieza sigue puesta: la que ya se sacó es suelta.
 */
final readonly class CambiarGrupoDePiezaAction
{
    public function __construct(private HistorialDePieza $historial) {}

    public function execute(Pieza $pieza, TipoEstructura $grupo, int $actorId): Pieza
    {
        return DB::transaction(function () use ($pieza, $grupo, $actorId): Pieza {
            $pieza = Pieza::query()->whereKey($pieza->id)->lockForUpdate()->sole();
            if ($pieza->situacion !== SituacionPieza::Puesta) {
                throw new ReglaDeNegocioException('pieza_no_esta_puesta', 'Esa pieza ya no está puesta en el vehículo: es una pieza suelta.');
            }

            $parte = EstructuraVehiculo::query()->where(['caso_id' => $pieza->caso_id, 'tipo' => $grupo])->first();
            if ($parte === null) {
                throw new ReglaDeNegocioException($grupo === TipoEstructura::Cabina ? 'cabina_no_aplica' : 'vehiculo_sin_partir',
                    $grupo === TipoEstructura::Cabina
                        ? 'Ese vehículo no tiene cabina: solo se parte en chasis y cabina una camioneta o un camión.'
                        : 'Ese vehículo no está partido: primero hay que partirlo.');
            }
            if ($parte->estado !== EstadoEstructura::Guardada) {
                throw new ReglaDeNegocioException('estructura_ya_no_esta', "{$parte->tipo->nombre()}: ya no está guardada (se compactó o se vendió).");
            }
            if ($pieza->estructura_id === $parte->id) {
                return $pieza;
            }

            $desde = $pieza->estructura?->tipo->value;
            $pieza->forceFill(['estructura_id' => $parte->id, 'updated_by' => $actorId])->save();
            $this->historial->anotar($pieza, MaquinaPieza::Grupo, $desde, $grupo->value, $actorId, "Está puesta en {$grupo->enDonde()}", 'estructura', $parte->uuid);
            event(new PiezaMovida($pieza->id, $pieza->caso_id));

            return $pieza;
        });
    }
}
