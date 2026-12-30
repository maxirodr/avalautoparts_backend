<?php

declare(strict_types=1);

namespace App\Modules\Importacion\Application\Services;

use App\Modules\Importacion\Domain\Enums\EstadoVentaVieja;
use App\Modules\Importacion\Domain\Enums\MotivoVentaPendiente;
use App\Modules\Importacion\Domain\Models\VentaSistemaViejo;
use App\Modules\Stock\Contracts\PiezaDisponible;
use App\Modules\Stock\Contracts\VentasDelSistemaViejo;
use App\Modules\Tramites\Contracts\RegistroObleasMigradas;

/**
 * El cruce de una venta del sistema viejo con su pieza (E1-IMP-07 crit. 2): por oblea primero, comparada sin ceros a
 * la izquierda; sin oblea, por RP + pieza del catálogo. Se descuenta sola solo si cruza con una sola pieza disponible.
 */
final readonly class CruceDeVentasViejas
{
    public function __construct(
        private VentasDelSistemaViejo $ventas,
        private RegistroObleasMigradas $obleas,
    ) {}

    /** Deja la venta descontada o pendiente con su motivo (no la guarda). */
    public function cruzar(VentaSistemaViejo $venta, ?int $actorId): void
    {
        $candidatas = $this->candidatas($venta);

        if (count($candidatas) === 1 && $candidatas[0]->estadoComercial === 'disponible') {
            $this->ventas->descontar($candidatas[0]->id, $actorId);
            $venta->fill(['estado' => EstadoVentaVieja::Descontada, 'motivo' => null, 'pieza_id' => $candidatas[0]->id]);

            return;
        }

        $venta->fill(['estado' => EstadoVentaVieja::Pendiente, 'motivo' => match (true) {
            $candidatas === [] => MotivoVentaPendiente::NoCruza,
            count($candidatas) > 1 => MotivoVentaPendiente::MasDeUna,
            default => MotivoVentaPendiente::NoDisponible,
        }]);
    }

    /** @return list<PiezaDisponible> */
    public function candidatas(VentaSistemaViejo $venta): array
    {
        if ($venta->oblea !== null) {
            $piezaId = $this->obleas->piezaDeLaOblea($venta->oblea);
            $pieza = $piezaId === null ? null : $this->ventas->pieza($piezaId);

            return $pieza === null ? [] : [$pieza];
        }

        if ($venta->rp === null || $venta->pieza_catalogo_id === null) {
            return [];
        }

        return $this->ventas->candidatas($venta->rp, $venta->pieza_catalogo_id);
    }
}
