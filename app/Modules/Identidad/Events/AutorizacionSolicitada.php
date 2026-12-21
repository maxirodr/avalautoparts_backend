<?php

declare(strict_types=1);

namespace App\Modules\Identidad\Events;

/** Alguien pidió la autorización de un superior. Se despacha dentro de la transacción del pedido. */
final readonly class AutorizacionSolicitada
{
    public function __construct(
        public string $autorizacionUuid,
        public string $permisoQueAutoriza,
        public string $resumen,
        public string $motivo,
        public int $solicitadaPor,
        public string $solicitante,
    ) {}
}
