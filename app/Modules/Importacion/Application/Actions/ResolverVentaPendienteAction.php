<?php

declare(strict_types=1);

namespace App\Modules\Importacion\Application\Actions;

use App\Modules\Importacion\Application\Services\CruceDeVentasViejas;
use App\Modules\Importacion\Domain\Enums\EstadoVentaVieja;
use App\Modules\Importacion\Domain\Models\VentaSistemaViejo;
use App\Modules\Stock\Contracts\PiezaDisponible;
use App\Modules\Stock\Contracts\VentasDelSistemaViejo;
use App\Shared\Auth\Actor;
use App\Shared\Exceptions\ReglaDeNegocioException;
use Illuminate\Support\Facades\DB;

/**
 * Resolver a mano una venta del sistema viejo que no cruzó o cruzó con más de una pieza (E1-IMP-07 crit. 2): se elige
 * cuál de las piezas que coinciden se vendió (y se descuenta), o se descarta porque no es ninguna del stock nuevo.
 */
final readonly class ResolverVentaPendienteAction
{
    public function __construct(
        private CruceDeVentasViejas $cruce,
        private VentasDelSistemaViejo $ventas,
    ) {}

    public function execute(string $ventaUuid, ?string $piezaUuid, Actor $actor): VentaSistemaViejo
    {
        return DB::transaction(function () use ($ventaUuid, $piezaUuid, $actor): VentaSistemaViejo {
            $venta = VentaSistemaViejo::query()->where('uuid', $ventaUuid)->lockForUpdate()->firstOrFail();

            if ($venta->estado !== EstadoVentaVieja::Pendiente) {
                throw new ReglaDeNegocioException('venta_ya_resuelta', 'Esa venta ya no está pendiente.');
            }

            if ($piezaUuid === null) {
                $venta->update(['estado' => EstadoVentaVieja::Descartada, 'resuelta_at' => now(), 'resuelta_por' => $actor->userId()]);

                return $venta;
            }

            $coinciden = array_values(array_filter(
                $this->cruce->candidatas($venta),
                static fn (PiezaDisponible $p): bool => $p->uuid === $piezaUuid && $p->estadoComercial === 'disponible',
            ));
            $pieza = $coinciden[0] ?? throw new ReglaDeNegocioException('pieza_no_corresponde', 'Esa pieza no es una de las que coinciden con la venta.');
            $this->ventas->descontar($pieza->id, $actor->userId());
            $venta->update([
                'estado' => EstadoVentaVieja::Resuelta, 'pieza_id' => $pieza->id, 'resuelta_at' => now(), 'resuelta_por' => $actor->userId(),
            ]);

            return $venta;
        });
    }
}
