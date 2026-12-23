<?php

declare(strict_types=1);

namespace App\Modules\Tramites\Application\Actions;

use App\Modules\Tramites\Application\Services\CambioDeEstadoTramite;
use App\Modules\Tramites\Application\Services\ConstanciaDelIngeniero;
use App\Modules\Tramites\Application\Services\TramiteBloqueado;
use App\Modules\Tramites\Domain\Enums\TramiteEstado;
use App\Modules\Tramites\Domain\Models\Tramite;
use App\Modules\Tramites\Events\TramiteEnviado;
use App\Shared\Auth\Actor;
use App\Shared\Exceptions\ReglaDeNegocioException;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * La planilla salió al ente: de rojo a blanco (§6.3). No se envía hasta que la documentación física está en Bahía
 * Blanca. Si la lista todavía se estaba armando, se presenta en el mismo paso y queda congelada. El envío en sí se
 * hace como hoy: el sistema no se conecta con el ente.
 */
final readonly class SendTramiteAction
{
    public function __construct(
        private TramiteBloqueado $tramites,
        private FreezeListaPiezasAction $congelar,
        private CambioDeEstadoTramite $estados,
        private ConstanciaDelIngeniero $constancia,
    ) {}

    public function execute(string $tramiteUuid, bool $sinAnexo, Actor $actor): Tramite
    {
        return DB::transaction(function () use ($tramiteUuid, $sinAnexo, $actor): Tramite {
            $tramite = $this->tramites->porUuid($tramiteUuid);

            if ($tramite->documentacion_en_bahia_at === null) {
                throw new ReglaDeNegocioException('falta_documentacion_en_bahia', 'No se puede enviar: la documentación física todavía no está en Bahía Blanca.');
            }

            if ($tramite->estado === TramiteEstado::Armando) {
                $tramite = $this->congelar->execute($tramiteUuid, $sinAnexo, $actor);
            } else {
                $this->constancia->avisarSiFalta($tramite, $sinAnexo, $actor, 'enviar al ente');
            }

            $this->estados->aplicar($tramite, TramiteEstado::Enviado, $actor->userId());
            $tramite->forceFill(['enviado_at' => $tramite->enviado_at ?? CarbonImmutable::now()])->save();

            event(new TramiteEnviado($tramite->caso_id, $tramite->uuid, $actor->userId()));

            return $tramite;
        });
    }
}
