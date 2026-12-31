<?php

declare(strict_types=1);

namespace App\Modules\Ordenes\Application\Actions;

use App\Modules\Ordenes\Application\Services\HistoriaDeLaOrden;
use App\Modules\Ordenes\Application\Services\ReglasDelPedido;
use App\Modules\Ordenes\Domain\Enums\EstadoOrden;
use App\Modules\Ordenes\Domain\Models\OrdenDesarme;
use App\Modules\Ordenes\Events\OrdenReasignada;
use App\Shared\Auth\Actor;
use App\Shared\Exceptions\ReglaDeNegocioException;
use Illuminate\Support\Facades\DB;

/**
 * «Reasignar» (C.5 Tablero de órdenes, H-SUP-14): el supervisor le pasa una orden trabada a otra persona que desarma,
 * o la devuelve al equipo de la ubicación. Si alguien la había tomado, vuelve a pedida y la suelta. Queda en la
 * historia de la orden. Reasignarla a quien ya la tiene no hace nada.
 */
final readonly class ReasignarOrdenAction
{
    public function __construct(
        private ReglasDelPedido $reglas,
        private HistoriaDeLaOrden $historia,
    ) {}

    public function execute(OrdenDesarme $orden, ?string $personaUuid, Actor $actor): OrdenDesarme
    {
        return DB::transaction(function () use ($orden, $personaUuid, $actor): OrdenDesarme {
            $orden = OrdenDesarme::query()->whereKey($orden->id)->lockForUpdate()->firstOrFail();

            match (true) {
                ! $orden->estado->abierta() => throw new ReglaDeNegocioException('orden_cerrada', 'Esa orden ya está cerrada.'),
                $orden->estado === EstadoOrden::EsperandoAutorizacion => throw new ReglaDeNegocioException('orden_esperando_autorizacion', 'Esa orden espera una autorización: todavía no salió al predio.'),
                default => null,
            };

            $persona = $this->reglas->dirigidaA($personaUuid);
            $laTiene = $orden->asignada_a ?? $orden->dirigida_a;
            if ($laTiene === $persona && ($persona !== null || $orden->estado !== EstadoOrden::EnDesarme)) {
                return $orden;
            }

            $this->historia->pasar(
                $orden,
                $orden->estado === EstadoOrden::EnDesarme ? EstadoOrden::Pedida : $orden->estado,
                $actor->userId(),
                ['dirigida_a' => $persona, 'asignada_a' => null, 'en_desarme_at' => null],
                $persona === null ? 'Reasignada al equipo de la ubicación' : 'Reasignada a otra persona',
            );
            event(new OrdenReasignada($orden->id, $orden->uuid, $persona, $actor->userId()));

            return $orden;
        });
    }
}
