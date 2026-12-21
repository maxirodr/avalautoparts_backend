<?php

declare(strict_types=1);

namespace App\Modules\Casos\Domain\ValueObjects;

use InvalidArgumentException;

/** Compra y venta publicadas para un día. El valor que se usa es el medio entre las dos (§6.1). */
final readonly class ValorDelDolar
{
    /**
     * @param  numeric-string  $compra
     * @param  numeric-string  $venta
     */
    public function __construct(public string $compra, public string $venta)
    {
        if (bccomp($compra, '0', 4) <= 0 || bccomp($venta, '0', 4) <= 0) {
            throw new InvalidArgumentException('La cotización no es válida.');
        }
    }
}
