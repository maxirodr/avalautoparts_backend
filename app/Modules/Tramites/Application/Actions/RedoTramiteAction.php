<?php

declare(strict_types=1);

namespace App\Modules\Tramites\Application\Actions;

use App\Modules\Tramites\Application\Services\CambioDeEstadoTramite;
use App\Modules\Tramites\Application\Services\TramiteBloqueado;
use App\Modules\Tramites\Domain\Enums\TramiteEstado;
use App\Modules\Tramites\Domain\Models\Tramite;
use App\Shared\Auth\Actor;
use Illuminate\Support\Facades\DB;

/**
 * Un trámite rechazado se rehace sobre el mismo caso, conservando lo ya cargado (§6.3): la lista se vuelve a poder
 * corregir y se vuelve a declarar. Quién la había presentado antes queda en la historia.
 */
final readonly class RedoTramiteAction
{
    public function __construct(
        private TramiteBloqueado $tramites,
        private CambioDeEstadoTramite $estados,
    ) {}

    public function execute(string $tramiteUuid, Actor $actor): Tramite
    {
        return DB::transaction(function () use ($tramiteUuid, $actor): Tramite {
            $tramite = $this->tramites->porUuid($tramiteUuid);
            $this->estados->aplicar($tramite, TramiteEstado::Armando, $actor->userId());
            $tramite->piezas()->update(['congelada' => false]);
            $tramite->forceFill(['lista_congelada_at' => null, 'lista_congelada_por' => null])->save();

            return $tramite;
        });
    }
}
