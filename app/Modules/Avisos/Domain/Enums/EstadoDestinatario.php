<?php

declare(strict_types=1);

namespace App\Modules\Avisos\Domain\Enums;

/** Dentro del sistema: pendiente (sin leer) → leido. Por correo: pendiente → enviado | fallido. */
enum EstadoDestinatario: string
{
    case Pendiente = 'pendiente';
    case Enviado = 'enviado';
    case Fallido = 'fallido';
    case Leido = 'leido';
}
