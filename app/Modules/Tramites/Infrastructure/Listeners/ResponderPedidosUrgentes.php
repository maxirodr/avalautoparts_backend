<?php

declare(strict_types=1);

namespace App\Modules\Tramites\Infrastructure\Listeners;

use App\Modules\Avisos\Contracts\Avisador;
use App\Modules\Avisos\Contracts\AvisoParaPersonas;
use App\Modules\Avisos\Contracts\SujetoDelAviso;
use App\Modules\Casos\Contracts\CasoLookup;
use App\Modules\Identidad\Contracts\DirectorioDePersonas;
use App\Modules\Tramites\Domain\Models\PedidoUrgente;
use App\Modules\Tramites\Domain\Models\Tramite;
use App\Modules\Tramites\Events\TramiteFinalizado;
use App\Modules\Tramites\Events\TramiteRechazado;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Queue\ShouldQueue;

/**
 * Le contesta al vendedor que pidió el trámite (§6.3): cuando está finalizado, el pedido queda resuelto; si el ente lo
 * rechazó, le avisa para que sepa qué decirle a su cliente, y el pedido sigue abierto.
 */
final class ResponderPedidosUrgentes implements ShouldQueue
{
    public string $queue = 'avisos';

    public int $tries = 5;

    public function __construct(
        private readonly Avisador $avisador,
        private readonly DirectorioDePersonas $personas,
        private readonly CasoLookup $casos,
    ) {}

    public function handle(TramiteFinalizado|TramiteRechazado $evento): void
    {
        $tramite = Tramite::query()->where('uuid', $evento->tramiteUuid)->firstOrFail();
        $abiertos = PedidoUrgente::query()->where('tramite_id', $tramite->id)->whereNull('resuelto_at')->get();
        $personas = $this->personas->activas(array_values(array_unique($abiertos->map(static fn (PedidoUrgente $p): int => $p->pedido_por)->all())));
        $finalizado = $evento instanceof TramiteFinalizado;

        if ($personas !== []) {
            $rp = $this->casos->porId($evento->casoId)?->rp;
            $vuelta = $tramite->historial()->max('id');
            $this->avisador->avisar(new AvisoParaPersonas(
                tipo: 'respuesta_tramite_urgente',
                titulo: $finalizado ? "Ya está finalizado el trámite del RP {$rp}" : "El ente rechazó el trámite del RP {$rp}",
                cuerpo: $finalizado
                    ? 'Las piezas autorizadas de ese vehículo ya se pueden facturar y entregar.'
                    : 'Administración lo tiene que rehacer. Las piezas siguen pendientes de habilitación.',
                userIds: $personas,
                idempotencyKey: "respuesta_tramite_urgente:{$tramite->uuid}:{$tramite->estado->value}:{$vuelta}",
                sujeto: new SujetoDelAviso('tramite', $tramite->uuid),
            ));
        }

        if ($finalizado) {
            PedidoUrgente::query()->whereKey($abiertos->modelKeys())->update(['resuelto_at' => CarbonImmutable::now(), 'resuelto_por' => $evento->actorId]);
        }
    }
}
