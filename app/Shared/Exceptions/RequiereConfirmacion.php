<?php

declare(strict_types=1);

namespace App\Shared\Exceptions;

use RuntimeException;

/**
 * Se puede hacer, pero la persona tiene que confirmarlo sabiendo lo que pasa (arquitectura §8).
 * Se responde 409 con { errors: { confirmacion: { tipo, detalle } } } y el front reenvía con la confirmación.
 */
final class RequiereConfirmacion extends RuntimeException
{
    public function __construct(
        public readonly string $tipo,
        string $detalle,
    ) {
        parent::__construct($detalle);
    }
}
