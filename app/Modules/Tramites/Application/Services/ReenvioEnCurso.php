<?php

declare(strict_types=1);

namespace App\Modules\Tramites\Application\Services;

use App\Modules\Tramites\Domain\Enums\CircuitoBaja;
use App\Modules\Tramites\Domain\Enums\EnvioReiterativo;
use App\Modules\Tramites\Domain\Enums\MotivoReenvio;
use App\Modules\Tramites\Domain\Enums\TramiteEstado;
use App\Modules\Tramites\Domain\Models\ReenvioTramite;
use App\Modules\Tramites\Domain\Models\Tramite;
use App\Shared\Calendario\CalendarioHabil;
use App\Shared\Exceptions\ReglaDeNegocioException;
use Carbon\CarbonImmutable;

/** Qué reenvío le toca a un trámite (§6.3), para el que manda el sistema y para el que se anota. */
final readonly class ReenvioEnCurso
{
    public function controlarQueSeReitere(Tramite $tramite): void
    {
        if ($tramite->circuito !== CircuitoBaja::Fisica04d) {
            throw new ReglaDeNegocioException('sin_reiterativo', 'En la baja digital no hay reiterativo: el ente observa el trámite y es otra gestión.');
        }

        if ($tramite->estado !== TramiteEstado::Enviado) {
            throw new ReglaDeNegocioException('tramite_no_espera_aprobacion', 'Solo se reenvía un trámite que está esperando la aprobación del ente.');
        }
    }

    /** Ya se confirmó y está saliendo, o salió hoy: hacerlo de nuevo sería mandarle dos veces lo mismo al ente. */
    public function yaEstaHecho(Tramite $tramite): bool
    {
        $abierto = $tramite->reenvioSinSalir();
        if ($abierto !== null) {
            return $abierto->envio_estado === EnvioReiterativo::Pendiente;
        }

        $hoy = CarbonImmutable::now(CalendarioHabil::ZONA_HORARIA)->startOfDay()->utc();

        return $tramite->reenviosDeLaPlanilla()->where('enviado_at', '>=', $hoy)->where('detectado_at', '>=', $tramite->estado_desde_at)->exists();
    }

    /** El propuesto o el que no pudo salir; si no hay, uno que se decide ahora. */
    public function tomar(Tramite $tramite, int $actorId): ReenvioTramite
    {
        return $tramite->reenvioSinSalir() ?? new ReenvioTramite([
            'tramite_id' => $tramite->id,
            'numero' => (int) $tramite->reenviosDeLaPlanilla()->max('numero') + 1,
            'motivo' => MotivoReenvio::Manual,
            'detectado_at' => CarbonImmutable::now(),
            'created_by' => $actorId,
        ]);
    }
}
