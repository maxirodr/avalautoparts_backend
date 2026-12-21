<?php

declare(strict_types=1);

namespace App\Modules\Identidad\Events;

/** Un superior resolvió el pedido. Se despacha dentro de la transacción que lo aplica. */
final readonly class AutorizacionFueResuelta
{
    public function __construct(
        public string $autorizacionUuid,
        public bool $aprobada,
        public string $resumen,
        public int $solicitadaPor,
        public string $resolvio,
        public ?string $motivo,
    ) {}
}
