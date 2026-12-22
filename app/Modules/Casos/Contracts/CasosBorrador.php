<?php

declare(strict_types=1);

namespace App\Modules\Casos\Contracts;

use App\Shared\Borradores\BorradorDelModulo;

/** Las cargas largas de Casos que se guardan solas (ADR-006 §5). */
enum CasosBorrador: string implements BorradorDelModulo
{
    case AltaCaso = 'alta_caso';

    public function permiso(): CasosPermiso
    {
        return CasosPermiso::Crear;
    }
}
