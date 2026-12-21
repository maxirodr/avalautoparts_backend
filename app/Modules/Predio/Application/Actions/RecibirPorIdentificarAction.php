<?php

declare(strict_types=1);

namespace App\Modules\Predio\Application\Actions;

use App\Modules\Avisos\Contracts\Avisador;
use App\Modules\Avisos\Contracts\AvisoParaPersonas;
use App\Modules\Avisos\Contracts\SujetoDelAviso;
use App\Modules\Casos\Contracts\CasoLookup;
use App\Modules\Casos\Contracts\CasosPermiso;
use App\Modules\Casos\Contracts\RegistrarCasoPorIdentificar;
use App\Modules\Identidad\Contracts\DirectorioDePersonas;
use App\Modules\Predio\Application\Data\NuevaRecepcion;
use App\Modules\Predio\Application\Data\RecepcionRegistrada;
use App\Modules\Predio\Application\Data\VehiculoSinCaso;
use App\Modules\Predio\Contracts\UbicacionDeVehiculos;
use Illuminate\Support\Facades\DB;
use LogicException;

/**
 * Llegó un vehículo que no está cargado (§6.2): se registra igual, sin RP, con su lugar, y le avisa a administración
 * para que lo complete. Ningún vehículo entra al predio sin quedar registrado.
 * El uuid del celular identifica la recepción y el caso: un reenvío no crea otro.
 */
final readonly class RecibirPorIdentificarAction
{
    public function __construct(
        private RegistrarCasoPorIdentificar $registrarCaso,
        private CasoLookup $casos,
        private RecibirVehiculoAction $recibir,
        private UbicacionDeVehiculos $ubicaciones,
        private DirectorioDePersonas $personas,
        private Avisador $avisador,
    ) {}

    public function execute(VehiculoSinCaso $datos, int $actorId): RecepcionRegistrada
    {
        return DB::transaction(function () use ($datos, $actorId): RecepcionRegistrada {
            $casoId = $this->registrarCaso->registrar($datos->uuid, $datos->dominio, $datos->comentario, $actorId);
            $caso = $this->casos->porId($casoId) ?? throw new LogicException("El caso por identificar {$casoId} no quedó registrado.");

            $registrada = $this->recibir->execute(new NuevaRecepcion(
                uuid: $datos->uuid,
                casoUuid: $caso->uuid,
                sectorUuid: $datos->sectorUuid,
                recibidaAt: $datos->recibidaAt,
                comentario: $datos->comentario,
            ), $actorId);

            if ($registrada->nueva) {
                $this->avisar($casoId, $caso->uuid, $datos->dominio);
            }

            return $registrada;
        }, attempts: 3);
    }

    private function avisar(int $casoId, string $casoUuid, ?string $dominio): void
    {
        $administracion = $this->personas->conPermiso(CasosPermiso::Crear->value);
        if ($administracion === []) {
            return;
        }

        $vehiculo = $dominio === null ? 'Un vehículo sin patente a la vista' : "El vehículo {$dominio}";
        $lugar = $this->ubicaciones->actual($casoId)->etiqueta ?? 'el predio';

        $this->avisador->avisar(new AvisoParaPersonas(
            tipo: 'vehiculo_por_identificar',
            titulo: 'Llegó un vehículo sin identificar',
            cuerpo: "{$vehiculo} llegó sin estar cargado y quedó en {$lugar}. Falta completar sus datos.",
            userIds: $administracion,
            idempotencyKey: "vehiculo_por_identificar:{$casoUuid}",
            sujeto: new SujetoDelAviso('caso', $casoUuid),
        ));
    }
}
