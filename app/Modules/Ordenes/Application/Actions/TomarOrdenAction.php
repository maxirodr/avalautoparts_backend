<?php

declare(strict_types=1);

namespace App\Modules\Ordenes\Application\Actions;

use App\Modules\Ordenes\Application\Services\HistoriaDeLaOrden;
use App\Modules\Ordenes\Domain\Enums\EstadoOrden;
use App\Modules\Ordenes\Domain\Models\OrdenDesarme;
use App\Modules\Ordenes\Events\OrdenTomada;
use App\Shared\Auth\Actor;
use App\Shared\Exceptions\ReglaDeNegocioException;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/** «La hago» (C.5): la orden pasa a en desarme a nombre de quien la tomó. Tomarla dos veces devuelve la misma. */
final readonly class TomarOrdenAction
{
    public function __construct(private HistoriaDeLaOrden $historia) {}

    public function execute(OrdenDesarme $orden, Actor $actor): OrdenDesarme
    {
        return DB::transaction(function () use ($orden, $actor): OrdenDesarme {
            $orden = OrdenDesarme::query()->whereKey($orden->id)->lockForUpdate()->firstOrFail();

            if ($orden->estado === EstadoOrden::EnDesarme && $orden->asignada_a === $actor->userId()) {
                return $orden;
            }

            match (true) {
                $orden->estado === EstadoOrden::EnDesarme => throw new ReglaDeNegocioException('orden_ya_tomada', 'Esa orden ya la tomó otra persona.'),
                $orden->estado === EstadoOrden::EsperandoAutorizacion => throw new ReglaDeNegocioException('orden_esperando_autorizacion', 'Esa orden espera la autorización del supervisor: todavía no se puede desarmar.'),
                $orden->estado === EstadoOrden::EsperandoAuto => throw new ReglaDeNegocioException('orden_esperando_auto', 'El vehículo está donde no se hace ese desarme: la orden espera que lo lleven.'),
                $orden->estado !== EstadoOrden::Pedida => throw new ReglaDeNegocioException('orden_cerrada', 'Esa orden ya está cerrada.'),
                $orden->dirigida_a !== null && $orden->dirigida_a !== $actor->userId() => throw new ReglaDeNegocioException('orden_dirigida_a_otro', 'Esa orden se la pidieron a otra persona.'),
                default => null,
            };

            $this->historia->pasar($orden, EstadoOrden::EnDesarme, $actor->userId(), [
                'asignada_a' => $actor->userId(),
                'en_desarme_at' => CarbonImmutable::now(),
            ]);
            event(new OrdenTomada($orden->id, $orden->uuid, $orden->caso_id, $orden->pieza_id, $orden->ubicacion_id, $actor->userId()));

            return $orden;
        });
    }
}
