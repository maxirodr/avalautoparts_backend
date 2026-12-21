<?php

declare(strict_types=1);

namespace App\Modules\Casos\Events;

use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;

/** Se pagó una orden con una o varias facturas (§6.1). **Async**, después del commit: sale un solo aviso. */
final readonly class OrdenDePagoConfirmada implements ShouldDispatchAfterCommit
{
    public function __construct(public string $ordenUuid) {}
}
