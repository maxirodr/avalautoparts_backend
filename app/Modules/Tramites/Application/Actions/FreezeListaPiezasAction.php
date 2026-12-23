<?php

declare(strict_types=1);

namespace App\Modules\Tramites\Application\Actions;

use App\Modules\Tramites\Application\Services\CambioDeEstadoTramite;
use App\Modules\Tramites\Application\Services\ConstanciaDelIngeniero;
use App\Modules\Tramites\Application\Services\ListaDePiezas;
use App\Modules\Tramites\Application\Services\TramiteBloqueado;
use App\Modules\Tramites\Domain\Enums\TramiteEstado;
use App\Modules\Tramites\Domain\Models\Tramite;
use App\Modules\Tramites\Domain\Models\TramitePieza;
use App\Shared\Auth\Actor;
use App\Shared\Exceptions\ReglaDeNegocioException;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * Presentar la lista de recuperables (§6.3): es la declaración jurada, así que queda quién la armó y cuándo y no se
 * toca más. No se avanza si a una pieza con número grabado le falta su número: el ente la anularía.
 * Si falta el anexo del ingeniero, avisa y sigue solo con `sinAnexo`.
 */
final readonly class FreezeListaPiezasAction
{
    public function __construct(
        private TramiteBloqueado $tramites,
        private ListaDePiezas $lista,
        private CambioDeEstadoTramite $estados,
        private ConstanciaDelIngeniero $constancia,
    ) {}

    public function execute(string $tramiteUuid, bool $sinAnexo, Actor $actor): Tramite
    {
        return DB::transaction(function () use ($tramiteUuid, $sinAnexo, $actor): Tramite {
            $tramite = $this->tramites->porUuid($tramiteUuid);
            if ($tramite->estado === TramiteEstado::ListaCongelada) {
                return $tramite;
            }

            $this->lista->completarNumeros($tramite);
            $sinNumero = $tramite->piezas->first(static fn (TramitePieza $p): bool => $p->faltaNumeroGrabado());
            if ($sinNumero !== null) {
                throw new ReglaDeNegocioException(
                    'falta_numero_grabado',
                    "Falta el número grabado de «{$sinNumero->piezaCatalogo->descripcion}». Sin ese número el ente anula la pieza.",
                );
            }

            $this->constancia->avisarSiFalta($tramite, $sinAnexo, $actor, 'presentar la lista');
            $this->estados->aplicar($tramite, TramiteEstado::ListaCongelada, $actor->userId());
            $tramite->piezas()->update(['congelada' => true]);
            $tramite->forceFill(['lista_congelada_at' => CarbonImmutable::now(), 'lista_congelada_por' => $actor->userId()])->save();

            return $tramite;
        });
    }
}
