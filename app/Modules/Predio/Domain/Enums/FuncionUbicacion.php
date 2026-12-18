<?php

declare(strict_types=1);

namespace App\Modules\Predio\Domain\Enums;

/** Funciones editables de cada ubicación (§6.4, glosario `FuncionUbicacion`). */
enum FuncionUbicacion: string
{
    case Vende = 'vende';
    case DesarmaExterior = 'desarma_exterior';
    case DesarmaInterior = 'desarma_interior';
    case GuardaAutos = 'guarda_autos';
    case GuardaAutopartes = 'guarda_autopartes';
}
