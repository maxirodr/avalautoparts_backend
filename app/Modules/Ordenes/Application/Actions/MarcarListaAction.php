<?php

declare(strict_types=1);

namespace App\Modules\Ordenes\Application\Actions;

use App\Modules\Ordenes\Application\Services\HistoriaDeLaOrden;
use App\Modules\Ordenes\Domain\Enums\EstadoOrden;
use App\Modules\Ordenes\Domain\Models\OrdenDesarme;
use App\Modules\Ordenes\Events\OrdenDesarmeCompletada;
use App\Modules\Stock\Contracts\DesarmeDePiezas;
use App\Modules\Stock\Contracts\PiezasParaDesarmar;
use App\Shared\Auth\Actor;
use App\Shared\Exceptions\ReglaDeNegocioException;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * La pieza está afuera (§6.5): la orden queda lista y Stock la saca del vehículo en la misma transacción
 * (`DesarmeDePiezas`, dudas.md DN-82): queda qué pieza salió de qué vehículo. El vendedor recibe el aviso.
 * Solo quien la tomó la marca lista; marcarla dos veces no hace nada nuevo.
 */
final readonly class MarcarListaAction
{
    public function __construct(
        private HistoriaDeLaOrden $historia,
        private PiezasParaDesarmar $piezas,
        private DesarmeDePiezas $desarme,
    ) {}

    public function execute(OrdenDesarme $orden, Actor $actor): OrdenDesarme
    {
        return DB::transaction(function () use ($orden, $actor): OrdenDesarme {
            $orden = OrdenDesarme::query()->whereKey($orden->id)->lockForUpdate()->firstOrFail();

            if ($orden->estado === EstadoOrden::Lista) {
                return $orden;
            }

            match (true) {
                $orden->estado === EstadoOrden::Pedida => throw new ReglaDeNegocioException('orden_sin_tomar', 'Primero tomá la orden («La hago»).'),
                $orden->estado !== EstadoOrden::EnDesarme => throw new ReglaDeNegocioException('orden_cerrada', 'Esa orden no está en desarme.'),
                $orden->asignada_a !== $actor->userId() => throw new ReglaDeNegocioException('orden_de_otro', 'Esa orden la está haciendo otra persona.'),
                default => null,
            };

            $pieza = $this->piezas->porIds([$orden->pieza_id])[$orden->pieza_id]
                ?? throw new ReglaDeNegocioException('pieza_inexistente', 'La pieza de esa orden ya no está en el stock. Avisale a supervisión.');
            $this->desarme->desarmada($pieza->uuid, $orden->uuid, $actor->userId());

            $this->historia->pasar($orden, EstadoOrden::Lista, $actor->userId(), ['lista_at' => CarbonImmutable::now()]);
            event(new OrdenDesarmeCompletada($orden->id, $orden->uuid, $orden->caso_id, $orden->pieza_id, $orden->ubicacion_id, $actor->userId()));

            return $orden;
        });
    }
}
