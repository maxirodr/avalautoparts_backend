<?php

declare(strict_types=1);

namespace App\Modules\Ordenes\Domain\Enums;

/**
 * Qué pasó con la corrección de stock que nace de un rechazo (§6.5, C.5): espera la aprobación de un superior,
 * se aplicó, o el superior no la aprobó (la pieza sigue figurando en el vehículo).
 */
enum EstadoAjusteDeStock: string
{
    case Pendiente = 'pendiente';
    case Aplicado = 'aplicado';
    case NoAprobado = 'no_aprobado';

    public function etiqueta(): string
    {
        return match ($this) {
            self::Pendiente => 'Corrige el stock · espera aprobación',
            self::Aplicado => 'Stock corregido',
            self::NoAprobado => 'La corrección del stock no se aprobó',
        };
    }
}
