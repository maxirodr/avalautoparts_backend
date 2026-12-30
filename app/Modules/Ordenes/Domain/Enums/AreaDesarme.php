<?php

declare(strict_types=1);

namespace App\Modules\Ordenes\Domain\Enums;

use App\Modules\Predio\Contracts\FuncionUbicacion;

/** Exterior: piezas sencillas, en el predio donde está el auto. Interior: el sector con elevador (§6.5). */
enum AreaDesarme: string
{
    case Exterior = 'exterior';
    case Interior = 'interior';

    public function etiqueta(): string
    {
        return match ($this) {
            self::Exterior => 'Desarme de exterior',
            self::Interior => 'Desarme de interior',
        };
    }

    public function funcion(): FuncionUbicacion
    {
        return match ($this) {
            self::Exterior => FuncionUbicacion::DesarmaExterior,
            self::Interior => FuncionUbicacion::DesarmaInterior,
        };
    }
}
