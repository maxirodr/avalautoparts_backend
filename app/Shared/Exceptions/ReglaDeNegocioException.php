<?php

declare(strict_types=1);

namespace App\Shared\Exceptions;

use RuntimeException;

/**
 * Regla de negocio violada (ADR-003 §3). Se responde 422 con { errors: { regla, detalle } }.
 * `regla` es un código estable para el front; `detalle` es el texto para la persona, en su idioma.
 */
class ReglaDeNegocioException extends RuntimeException
{
    public function __construct(
        public readonly string $regla,
        string $detalle,
    ) {
        parent::__construct($detalle);
    }

    public function detalle(): string
    {
        return $this->getMessage();
    }
}
