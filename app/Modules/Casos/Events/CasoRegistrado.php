<?php

declare(strict_types=1);

namespace App\Modules\Casos\Events;

use App\Modules\Casos\Contracts\PiezaPedidaData;

/**
 * Administración dio de alta el caso y quedó con su RP (§6.1). **Sync**: se despacha dentro de la transacción del
 * alta (Tramites crea el trámite según el tipo, Casos08 abre el 08); si un consumidor falla, no hay alta ni RP.
 * También se publica al completar un "por identificar".
 */
final readonly class CasoRegistrado
{
    /** @param  list<PiezaPedidaData>  $piezasPedidas */
    public function __construct(
        public int $casoId,
        public string $casoUuid,
        public int $rp,
        public string $tipoCaso,
        public ?string $variante08,
        public ?int $companiaId,
        public array $piezasPedidas,
        public ?int $actorId,
    ) {}
}
