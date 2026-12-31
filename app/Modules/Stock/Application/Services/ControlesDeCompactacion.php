<?php

declare(strict_types=1);

namespace App\Modules\Stock\Application\Services;

use App\Modules\Casos\Contracts\BajaRegistral;
use App\Modules\Stock\Application\Data\ControlDeCompactacion;
use App\Modules\Stock\Contracts\OrdenesDeLosVehiculos;
use App\Modules\Stock\Domain\Enums\ConfirmacionPieza;
use App\Modules\Stock\Domain\Enums\EstadoComercialPieza;
use App\Modules\Stock\Domain\Enums\SituacionPieza;
use App\Modules\Stock\Domain\Models\Pieza;
use App\Modules\Tramites\Contracts\TramiteDeCaso;

/**
 * Arma el control de la compactación con lo que sabe cada módulo (§6.4): Casos, si el vehículo está dado de baja;
 * Tramites, si el trámite de las piezas está finalizado; Stock, lo que sigue puesto y su estado comercial —el que
 * mantiene al día el importador diario de ventas mientras conviven los dos sistemas (§10)—; Órdenes, lo que está pedido.
 */
final readonly class ControlesDeCompactacion
{
    public function __construct(
        private BajaRegistral $bajas,
        private TramiteDeCaso $tramites,
        private OrdenesDeLosVehiculos $ordenes,
    ) {}

    /** `estructuraId` null = el vehículo entero. Con `bloquear`, deja las piezas puestas bloqueadas hasta el commit. */
    public function de(int $casoId, ?int $estructuraId, bool $bloquear = false): ControlDeCompactacion
    {
        $puestas = Pieza::query()
            ->where('caso_id', $casoId)
            ->where('situacion', SituacionPieza::Puesta)
            ->where('confirmacion', '!=', ConfirmacionPieza::Descartada)
            ->when($estructuraId !== null, fn ($q) => $q->where('estructura_id', $estructuraId))
            ->when($bloquear, fn ($q) => $q->lockForUpdate())
            ->orderBy('pieza_catalogo_id')->orderBy('id')->get();
        $ids = $puestas->pluck('id')->all();

        return new ControlDeCompactacion(
            dadoDeBaja: $this->bajas->dadosDeBaja([$casoId]) !== [],
            tramiteFinalizado: $this->tramites->aptitud($casoId)->apto,
            puestas: $puestas,
            comprometidas: $puestas->filter(static fn (Pieza $p): bool => $p->estado_comercial !== EstadoComercialPieza::Disponible)->values(),
            conOrdenAbierta: array_values(array_intersect($this->ordenes->piezasConOrdenAbierta([$casoId]), $ids)),
        );
    }
}
