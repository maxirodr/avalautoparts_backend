<?php

declare(strict_types=1);

namespace App\Modules\Casos\Domain\Enums;

/** De qué es el formulario de baja: del vehículo entero, o del chasis y del motor en el 04CAM (§6.1). */
enum ParteFormulario: string
{
    case Vehiculo = 'vehiculo';
    case Chasis = 'chasis';
    case Motor = 'motor';

    public function etiqueta(): string
    {
        return match ($this) {
            self::Vehiculo => 'Vehículo',
            self::Chasis => 'Chasis',
            self::Motor => 'Motor',
        };
    }
}
