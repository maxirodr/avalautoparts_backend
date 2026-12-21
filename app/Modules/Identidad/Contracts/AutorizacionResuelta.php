<?php

declare(strict_types=1);

namespace App\Modules\Identidad\Contracts;

use App\Shared\Auth\Actor;

/**
 * Lo que recibe el manejador al resolverse el pedido. `id` es la FK que guarda la fila que usó la autorización
 * (`casos.anulado_autorizacion_id`); null solo si el cliente configuró que esa acción no pide autorización.
 * `actor` es quien resolvió; `solicitadaPor`, quien la pidió.
 */
final readonly class AutorizacionResuelta
{
    /** @param  array<string, mixed>  $datos */
    public function __construct(
        public ?int $id,
        public string $tipo,
        public SujetoDeAutorizacion $sujeto,
        public array $datos,
        public string $motivoSolicitud,
        public int $solicitadaPor,
        public Actor $actor,
        public ?string $motivoResolucion = null,
    ) {}
}
