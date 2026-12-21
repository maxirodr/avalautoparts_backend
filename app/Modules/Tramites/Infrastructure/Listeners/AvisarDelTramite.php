<?php

declare(strict_types=1);

namespace App\Modules\Tramites\Infrastructure\Listeners;

use App\Modules\Avisos\Contracts\Avisador;
use App\Modules\Avisos\Contracts\AvisoParaPersonas;
use App\Modules\Avisos\Contracts\DestinatariosDeAvisos;
use App\Modules\Avisos\Contracts\SujetoDelAviso;
use App\Modules\Casos\Contracts\CasoLookup;
use App\Modules\Identidad\Contracts\DirectorioDePersonas;
use App\Modules\Tramites\Contracts\TramitesPermiso;
use App\Modules\Tramites\Domain\Models\PedidoUrgente;
use App\Modules\Tramites\Events\TramitePorVencer;
use App\Modules\Tramites\Events\TramiteSinAvanzar;
use App\Modules\Tramites\Events\TramiteUrgentePedido;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Queue\ShouldQueue;

/**
 * Lo que administración no puede dejar pasar (§6.3): el reiterativo, el vencimiento y el pedido urgente. Les llega a
 * quienes eligieron ese aviso; si nadie lo configuró, a quienes gestionan trámites.
 */
final class AvisarDelTramite implements ShouldQueue
{
    public string $queue = 'avisos';

    public int $tries = 5;

    public function __construct(
        private readonly Avisador $avisador,
        private readonly DestinatariosDeAvisos $destinatarios,
        private readonly DirectorioDePersonas $personas,
        private readonly CasoLookup $casos,
    ) {}

    public function handle(TramiteSinAvanzar|TramitePorVencer|TramiteUrgentePedido $evento): void
    {
        $vehiculo = $this->vehiculo($evento->casoId);

        [$tipo, $titulo, $cuerpo, $clave] = match (true) {
            $evento instanceof TramiteSinAvanzar => [
                'tramite_sin_avanzar',
                "El trámite no avanza: {$vehiculo}",
                "Pasaron más de {$evento->diasHabiles} días hábiles desde que se envió y no figura aprobado. Fijate en la consulta del ente y, si sigue igual, reenviá la planilla.",
                $evento->reenvioUuid,
            ],
            $evento instanceof TramitePorVencer => [
                'tramite_por_vencer',
                "Trámite por vencer: {$vehiculo}",
                'El plazo de este trámite vence el '.CarbonImmutable::parse($evento->vence)->format('d/m/Y').' y todavía no está finalizado.',
                "{$evento->tramiteUuid}:{$evento->vence}:{$evento->umbralDias}",
            ],
            default => [
                'tramite_urgente',
                "Piden con urgencia el trámite: {$vehiculo}",
                PedidoUrgente::query()->where('uuid', $evento->pedidoUuid)->value('motivo') ?? 'Un vendedor necesita que se finalice este trámite.',
                $evento->pedidoUuid,
            ],
        };

        $personas = $this->destinatarios->personasPara($tipo) ?: $this->personas->conPermiso(TramitesPermiso::Gestionar->value);
        if ($personas !== []) {
            $this->avisador->avisar(new AvisoParaPersonas($tipo, $titulo, $cuerpo, $personas, "{$tipo}:{$clave}", new SujetoDelAviso('tramite', $evento->tramiteUuid)));
        }
    }

    private function vehiculo(int $casoId): string
    {
        $caso = $this->casos->porId($casoId);

        return trim("RP {$caso?->rp} {$caso?->dominio}");
    }
}
