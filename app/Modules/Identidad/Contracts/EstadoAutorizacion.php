<?php

declare(strict_types=1);

namespace App\Modules\Identidad\Contracts;

/**
 * `consumida` = aprobada y ya aplicada: sirve para una sola operación. Como aprobar y aplicar van en la misma
 * transacción, `aprobada` no queda a la vista. `vencida` está reservada: el documento no fija ningún vencimiento.
 */
enum EstadoAutorizacion: string
{
    case Pendiente = 'pendiente';
    case Aprobada = 'aprobada';
    case Rechazada = 'rechazada';
    case Consumida = 'consumida';
    case Vencida = 'vencida';

    public function etiqueta(): string
    {
        return match ($this) {
            self::Pendiente => 'Esperando autorización',
            self::Aprobada, self::Consumida => 'Autorizada',
            self::Rechazada => 'Rechazada',
            self::Vencida => 'Vencida',
        };
    }
}
