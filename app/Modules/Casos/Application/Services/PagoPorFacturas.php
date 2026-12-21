<?php

declare(strict_types=1);

namespace App\Modules\Casos\Application\Services;

use App\Modules\Casos\Domain\Enums\EstadoPago;
use App\Modules\Casos\Domain\Models\Caso;
use App\Modules\Casos\Domain\Models\FacturaProveedor;
use Carbon\CarbonImmutable;
use Illuminate\Support\Carbon;

/** Un vehículo queda pagado cuando están pagas todas sus facturas (§6.1). Dentro de la transacción de quien llama. */
final readonly class PagoPorFacturas
{
    public function __construct(private PagoDelCaso $pago) {}

    /** @param  list<int>  $casoIds */
    public function aplicar(array $casoIds, CarbonImmutable $fecha, int $actorId): void
    {
        foreach (Caso::query()->whereIn('id', $casoIds)->orderBy('id')->lockForUpdate()->with('facturas.ordenes')->get() as $caso) {
            if ($caso->facturas->isEmpty() || $caso->facturas->contains(static fn (FacturaProveedor $f): bool => $f->saldo() > 0)) {
                continue;
            }

            // La fecha del pago es la que toma la cotización si el costo está en dólares.
            $caso->fecha_pago_unidad ??= Carbon::instance($fecha);
            $caso->save();
            $this->pago->pasarA($caso, EstadoPago::Pagado, $fecha, $actorId, avisar: false);
        }
    }
}
