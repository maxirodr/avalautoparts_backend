<?php

declare(strict_types=1);

namespace App\Modules\Tramites\Domain\Enums;

/** Qué pasó con el correo del reiterativo después de que una persona lo confirmó (§6.3). */
enum EnvioReiterativo: string
{
    case Pendiente = 'pendiente';
    case Enviado = 'enviado';
    case Fallido = 'fallido';
}
