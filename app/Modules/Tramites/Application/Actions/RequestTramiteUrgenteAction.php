<?php

declare(strict_types=1);

namespace App\Modules\Tramites\Application\Actions;

use App\Modules\Casos\Contracts\CasoLookup;
use App\Modules\Tramites\Application\Services\TramiteBloqueado;
use App\Modules\Tramites\Domain\Enums\TramiteEstado;
use App\Modules\Tramites\Domain\Models\PedidoUrgente;
use App\Modules\Tramites\Domain\Models\Tramite;
use App\Modules\Tramites\Events\TramiteUrgentePedido;
use App\Shared\Auth\Actor;
use App\Shared\Exceptions\ReglaDeNegocioException;
use Illuminate\Support\Facades\DB;

/**
 * Un vendedor pide, desde el RP que está mirando, que se finalice el trámite (§6.3): hoy lo hace por teléfono o por
 * WhatsApp. Si ya lo había pedido, devuelve el mismo pedido.
 */
final readonly class RequestTramiteUrgenteAction
{
    public function __construct(
        private CasoLookup $casos,
        private TramiteBloqueado $tramites,
    ) {}

    public function execute(int $rp, ?string $motivo, Actor $actor): PedidoUrgente
    {
        $caso = $this->casos->porRp($rp) ?? throw new ReglaDeNegocioException('rp_inexistente', "No hay ningún vehículo con el RP {$rp}.");
        $uuid = Tramite::query()->where('caso_id', $caso->id)->value('uuid')
            ?? throw new ReglaDeNegocioException('caso_sin_tramite', 'Ese vehículo no tiene un trámite de baja que finalizar.');

        return DB::transaction(function () use ($uuid, $motivo, $actor): PedidoUrgente {
            $tramite = $this->tramites->porUuid((string) $uuid);
            if ($tramite->estado === TramiteEstado::Finalizado) {
                throw new ReglaDeNegocioException('tramite_ya_finalizado', 'El trámite de ese vehículo ya está finalizado.');
            }

            $abierto = PedidoUrgente::query()->where(['tramite_id' => $tramite->id, 'pedido_por' => $actor->userId()])->whereNull('resuelto_at')->first();
            if ($abierto !== null) {
                return $abierto;
            }

            $pedido = PedidoUrgente::query()->create(['tramite_id' => $tramite->id, 'pedido_por' => $actor->userId(), 'motivo' => $motivo]);
            event(new TramiteUrgentePedido($tramite->caso_id, $tramite->uuid, $pedido->uuid, $actor->userId()));

            return $pedido;
        });
    }
}
