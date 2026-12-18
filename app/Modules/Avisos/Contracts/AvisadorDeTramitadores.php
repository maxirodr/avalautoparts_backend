<?php

declare(strict_types=1);

namespace App\Modules\Avisos\Contracts;

/**
 * Correo a los tramitadores de la compañía según su configuración (§6.1), con el texto armado de la plantilla.
 * Cada envío queda registrado (qué, a quién, cuándo).
 */
interface AvisadorDeTramitadores
{
    /**
     * Idempotente por `idempotencyKey`. Devuelve el uuid del aviso, o null si no sale a nadie:
     * la compañía no tiene ese aviso configurado o la plantilla está inactiva.
     */
    public function avisarATramitadores(AvisoParaTramitadores $aviso): ?string;
}
