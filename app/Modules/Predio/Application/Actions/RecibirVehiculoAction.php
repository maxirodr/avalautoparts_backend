<?php

declare(strict_types=1);

namespace App\Modules\Predio\Application\Actions;

use App\Modules\Casos\Contracts\CasoBloqueos;
use App\Modules\Casos\Contracts\CasoLookup;
use App\Modules\Predio\Application\Data\DiferenciaMarcada;
use App\Modules\Predio\Application\Data\NuevaRecepcion;
use App\Modules\Predio\Application\Data\RecepcionRegistrada;
use App\Modules\Predio\Application\Services\VeredictoDeRecepcion;
use App\Modules\Predio\Contracts\DiferenciaDeRecepcion;
use App\Modules\Predio\Contracts\UbicacionDeVehiculos;
use App\Modules\Predio\Domain\Enums\EstadoRecepcion;
use App\Modules\Predio\Domain\Enums\MotivoUbicacion;
use App\Modules\Predio\Domain\Enums\SituacionVehiculo;
use App\Modules\Predio\Domain\Models\Recepcion;
use App\Modules\Predio\Domain\Models\Sector;
use App\Modules\Predio\Domain\Models\UbicacionVehiculo;
use App\Modules\Predio\Events\VehiculoRecibido;
use App\Modules\Tramites\Contracts\CatalogoPiezas;
use App\Shared\Exceptions\ReglaDeNegocioException;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * Dar por recibido un vehículo desde el celular (§6.2): el veredicto lo pone el sistema, el no apto se recibe y
 * se ubica igual con su motivo, y queda en su sector (o en la provisoria). Todo o nada.
 * Idempotente por el uuid del celular: el reenvío devuelve la recepción que ya estaba (§4, ADR-006).
 */
final readonly class RecibirVehiculoAction
{
    public function __construct(
        private CasoLookup $casos,
        private CasoBloqueos $bloqueos,
        private VeredictoDeRecepcion $veredicto,
        private UbicacionDeVehiculos $ubicaciones,
        private UbicarVehiculoAction $ubicar,
        private CatalogoPiezas $catalogo,
    ) {}

    public function execute(NuevaRecepcion $datos, int $actorId): RecepcionRegistrada
    {
        return DB::transaction(function () use ($datos, $actorId): RecepcionRegistrada {
            $enviada = Recepcion::query()->where('uuid', $datos->uuid)->lockForUpdate()->first();
            if ($enviada !== null) {
                return new RecepcionRegistrada($enviada, nueva: false);
            }

            $caso = $this->casos->porUuid($datos->casoUuid);
            if ($caso === null || $this->bloqueos->estaAnulado($caso->id)) {
                throw new ReglaDeNegocioException('caso_no_disponible', 'Ese caso ya no está disponible. Buscá el vehículo de nuevo.');
            }

            $this->verificarQueNoEste($caso->id);

            $sectorId = Sector::query()->where('uuid', $datos->sectorUuid)->value('id');
            if (! is_int($sectorId)) {
                throw new ReglaDeNegocioException('sector_no_disponible', 'Ese sector ya no está disponible. Elegí otro.');
            }

            $ahora = CarbonImmutable::now();
            // La hora del celular vale (pudo cargarse sin señal), pero nunca queda en el futuro.
            $recibidaAt = $datos->recibidaAt === null || $datos->recibidaAt->greaterThan($ahora) ? $ahora : $datos->recibidaAt;
            $aptitud = $this->veredicto->de($caso);
            $lugar = $this->ubicar->execute($caso->id, $sectorId, MotivoUbicacion::Recepcion, $actorId, desde: $recibidaAt);

            $recepcion = Recepcion::query()->create([
                'uuid' => $datos->uuid,
                'caso_id' => $caso->id,
                'recibida_por' => $actorId,
                'recibida_at' => $recibidaAt,
                'apto' => $aptitud->apto,
                'motivo_no_apto' => $aptitud->motivo,
                'por_identificar' => $caso->rp === null,
                'comentario' => $datos->comentario,
                'estado' => EstadoRecepcion::Cerrada,
                'cerrada_at' => $ahora,
                'ubicacion_vehiculo_id' => $lugar->ubicacion->id,
                'created_by' => $actorId,
                'updated_by' => $actorId,
            ]);

            $this->guardarDiferencias($recepcion, $datos->diferencias);

            event(new VehiculoRecibido(
                casoId: $caso->id,
                recepcionUuid: $recepcion->uuid,
                porIdentificar: $caso->rp === null,
                actorId: $actorId,
                diferencias: array_map(fn (DiferenciaMarcada $d): DiferenciaDeRecepcion => new DiferenciaDeRecepcion(
                    $d->piezaUuid, $d->tipo->value, $d->quedan, $d->comentario,
                ), $datos->diferencias),
                piezasConfirmadas: $datos->piezasConfirmadas,
            ));

            return new RecepcionRegistrada($recepcion, nueva: true);
        }, attempts: 3);
    }

    /** @param  list<DiferenciaMarcada>  $diferencias */
    private function guardarDiferencias(Recepcion $recepcion, array $diferencias): void
    {
        $catalogo = $this->catalogo->porUuids(array_map(fn (DiferenciaMarcada $d): string => $d->piezaUuid, $diferencias));

        foreach ($diferencias as $diferencia) {
            $pieza = $catalogo[$diferencia->piezaUuid] ?? null;
            if ($pieza === null) {
                throw new ReglaDeNegocioException('pieza_desconocida', 'Una de las piezas marcadas ya no está en el catálogo. Volvé a abrir el vehículo.');
            }

            $recepcion->diferencias()->create([
                'pieza_catalogo_id' => $pieza->id,
                'tipo' => $diferencia->tipo,
                'cantidad' => $diferencia->cantidad,
                'quedan' => $diferencia->quedan,
                'comentario' => $diferencia->comentario,
            ]);
        }
    }

    /** Dos celulares no reciben el mismo vehículo: la lectura bloqueante hace esperar (o reintentar) al segundo. */
    private function verificarQueNoEste(int $casoId): void
    {
        $vigente = UbicacionVehiculo::query()->vigentes()
            ->where('caso_id', $casoId)->whereNull('estructura_id')
            ->lockForUpdate()->first();

        // El que salió de un predio y llega a otro se vuelve a recibir.
        if ($vigente?->situacion === SituacionVehiculo::EnPredio) {
            $lugar = $this->ubicaciones->actual($casoId);
            $donde = $lugar === null ? '' : " Está en {$lugar->etiqueta}.";

            throw new ReglaDeNegocioException('vehiculo_ya_recibido', 'Ese vehículo ya está recibido.'.$donde);
        }
    }
}
