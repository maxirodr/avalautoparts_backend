<?php

declare(strict_types=1);

namespace App\Modules\Stock\Events;

/** La pieza pasó a vendida o volvió a estar disponible (hoy, por las ventas del sistema anterior). Reproyecta el mostrador. */
final readonly class EstadoComercialDePiezaCambiado
{
    public function __construct(
        public int $piezaId,
        public ?int $casoId,
        public string $desde,
        public string $hacia,
    ) {}
}
