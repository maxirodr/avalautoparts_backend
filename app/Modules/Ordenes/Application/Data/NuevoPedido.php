<?php

declare(strict_types=1);

namespace App\Modules\Ordenes\Application\Data;

/** Lo que manda el vendedor desde el mostrador (C.5 «El pedido de desarme»). El uuid lo genera la pantalla. */
final readonly class NuevoPedido
{
    public function __construct(
        public string $uuid,
        public string $piezaUuid,
        public bool $clienteEsperando = false,
        public ?string $nota = null,
        public ?string $clienteNombre = null,
        public ?string $sucursalRetiroUuid = null,
        public ?string $dirigidaAUuid = null,
        public ?string $consultaUuid = null,
        public ?string $motivoExcepcion = null,
        public bool $seguirIgual = false,
    ) {}
}
