<?php

declare(strict_types=1);

namespace App\Modules\Tramites\Application\Actions;

use App\Modules\Tramites\Contracts\TramitesParametro;
use App\Modules\Tramites\Domain\Enums\CircuitoBaja;
use App\Modules\Tramites\Domain\Enums\MotivoReenvio;
use App\Modules\Tramites\Domain\Enums\TramiteEstado;
use App\Modules\Tramites\Domain\Models\ReenvioTramite;
use App\Modules\Tramites\Domain\Models\Tramite;
use App\Modules\Tramites\Events\TramiteSinAvanzar;
use App\Shared\Calendario\CalendarioHabil;
use App\Shared\Parametros\Parametros;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * El reiterativo (§6.3): en la baja física, pasados los días hábiles configurados desde el último envío sin que se
 * registre la aprobación, se propone volver a mandar la planilla. No manda nada: lo confirma una persona. En la baja
 * digital el ente no se demora: observa, y es otra gestión (D-191).
 */
final readonly class DetectarReiterativosAction
{
    public function __construct(
        private Parametros $parametros,
        private CalendarioHabil $calendario,
    ) {}

    /** @return int cuántos se propusieron */
    public function execute(): int
    {
        $dias = max(1, $this->parametros->dias(TramitesParametro::ReiterativoDiasHabiles));
        $propuestos = 0;

        $ids = Tramite::query()->sinFinalizar()
            ->where('estado', TramiteEstado::Enviado)->where('circuito', CircuitoBaja::Fisica04d)
            ->where('estado_desde_at', '<=', CarbonImmutable::now()->subDays($dias))
            ->pluck('id');

        foreach ($ids as $id) {
            $propuestos += DB::transaction(fn (): int => $this->proponer((int) $id, $dias) ? 1 : 0);
        }

        return $propuestos;
    }

    private function proponer(int $tramiteId, int $dias): bool
    {
        $tramite = Tramite::query()->whereKey($tramiteId)->lockForUpdate()->firstOrFail();
        if ($tramite->estado !== TramiteEstado::Enviado || $tramite->reenvioPropuesto() !== null) {
            return false;
        }

        $desde = $tramite->ultimoEnvioAt();
        $vence = $this->calendario->sumarDiasHabiles($desde, $dias)->endOfDay();
        if ($vence->isFuture()) {
            return false;
        }

        $reenvio = ReenvioTramite::query()->create([
            'tramite_id' => $tramite->id,
            'numero' => (int) $tramite->reenviosDeLaPlanilla()->max('numero') + 1,
            'motivo' => MotivoReenvio::SinAvanzar,
            'detectado_at' => CarbonImmutable::now(),
        ]);
        event(new TramiteSinAvanzar($tramite->caso_id, $tramite->uuid, $reenvio->uuid, $dias));

        return true;
    }
}
