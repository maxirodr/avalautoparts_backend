<?php

declare(strict_types=1);

namespace App\Modules\Avisos\Contracts;

/**
 * Avisar dentro del sistema a las personas que tienen que enterarse (§4). A quien eligió recibirlos
 * también por correo, se le encola el correo (cola `mail`, después del commit). Nunca WhatsApp (§9).
 */
interface Avisador
{
    /** Idempotente por `idempotencyKey`: devuelve el uuid del aviso, nuevo o el que ya existía. */
    public function avisar(AvisoParaPersonas $aviso): string;
}
