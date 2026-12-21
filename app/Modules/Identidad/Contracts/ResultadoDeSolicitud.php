<?php

declare(strict_types=1);

namespace App\Modules\Identidad\Contracts;

/**
 * Qué pasó con el pedido: quedó esperando (con su uuid) o el cliente configuró que esa acción no pide
 * autorización y ya se aplicó (`aplicada`, sin uuid). `yaEstabaPedida`: había uno pendiente y es ese.
 */
final readonly class ResultadoDeSolicitud
{
    private function __construct(
        public bool $aplicada,
        public ?string $autorizacionUuid,
        public bool $yaEstabaPedida,
    ) {}

    public static function aplicada(): self
    {
        return new self(true, null, false);
    }

    public static function pendiente(string $uuid, bool $yaEstabaPedida = false): self
    {
        return new self(false, $uuid, $yaEstabaPedida);
    }
}
