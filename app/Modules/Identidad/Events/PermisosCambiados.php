<?php

declare(strict_types=1);

namespace App\Modules\Identidad\Events;

use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;

/**
 * Cambió la matriz, un rol, un ajuste o el catálogo. Se despacha después del commit:
 * nadie lee la versión nueva de permisos antes de que el cambio esté confirmado (ADR-004 §9).
 */
final readonly class PermisosCambiados implements ShouldDispatchAfterCommit
{
    public function __construct(public string $motivo) {}
}
