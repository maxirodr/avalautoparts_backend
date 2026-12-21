<?php

declare(strict_types=1);

namespace App\Modules\Tramites\Application\Actions;

use App\Modules\Tramites\Application\Services\CambioDeEstadoTramite;
use App\Modules\Tramites\Application\Services\TramiteBloqueado;
use App\Modules\Tramites\Domain\Enums\TramiteEstado;
use App\Modules\Tramites\Domain\Models\Tramite;
use App\Modules\Tramites\Events\TramiteRechazado;
use App\Shared\Auth\Actor;
use Illuminate\Support\Facades\DB;

/**
 * Rechazo formal del ente, con su motivo (§6.3). El caso no desaparece de la vista: las piezas siguen pendientes de
 * habilitación y las obleas que ya se consumieron quedan registradas donde estaban.
 */
final readonly class RejectTramiteAction
{
    public function __construct(
        private TramiteBloqueado $tramites,
        private CambioDeEstadoTramite $estados,
    ) {}

    public function execute(string $tramiteUuid, string $motivo, Actor $actor): Tramite
    {
        return DB::transaction(function () use ($tramiteUuid, $motivo, $actor): Tramite {
            $tramite = $this->tramites->porUuid($tramiteUuid);
            $tramite->rechazo_motivo = $motivo;
            $this->estados->aplicar($tramite, TramiteEstado::Rechazado, $actor->userId(), $motivo);

            event(new TramiteRechazado($tramite->caso_id, $tramite->uuid, $actor->userId()));

            return $tramite;
        });
    }
}
