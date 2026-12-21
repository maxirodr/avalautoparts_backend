<?php

declare(strict_types=1);

namespace App\Modules\Tramites\Application\Actions;

use App\Modules\Tramites\Application\Services\CambioDeEstadoTramite;
use App\Modules\Tramites\Application\Services\TramiteBloqueado;
use App\Modules\Tramites\Domain\Enums\TramiteEstado;
use App\Modules\Tramites\Domain\Models\Tramite;
use App\Modules\Tramites\Events\TramiteFinalizado;
use App\Shared\Auth\Actor;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * Administración registra que el ente aprobó el trámite: de blanco a azul (§6.3). En la baja física lo ve en la
 * consulta pública; en la digital, en el archivo que devuelve el ente. Desde acá el sistema hace el resto solo.
 * Registrarlo dos veces no hace nada.
 */
final readonly class FinishTramiteAction
{
    public function __construct(
        private TramiteBloqueado $tramites,
        private CambioDeEstadoTramite $estados,
    ) {}

    public function execute(string $tramiteUuid, ?CarbonImmutable $aprobadoEl, Actor $actor): Tramite
    {
        return DB::transaction(function () use ($tramiteUuid, $aprobadoEl, $actor): Tramite {
            $tramite = $this->tramites->porUuid($tramiteUuid);
            if ($tramite->estado === TramiteEstado::Finalizado) {
                return $tramite;
            }

            $this->estados->aplicar($tramite, TramiteEstado::Finalizado, $actor->userId());
            $tramite->forceFill(['finalizado_at' => $aprobadoEl ?? CarbonImmutable::now(), 'finalizado_por' => $actor->userId()])->save();

            event(new TramiteFinalizado($tramite->caso_id, $tramite->uuid, $actor->userId()));

            return $tramite;
        });
    }
}
