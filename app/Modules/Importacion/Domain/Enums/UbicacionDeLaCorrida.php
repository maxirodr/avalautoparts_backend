<?php

declare(strict_types=1);

namespace App\Modules\Importacion\Domain\Enums;

/** Qué lugar se elige al subir la planilla: el predio de las posiciones (§10, «predio por predio») o el depósito del stock. */
enum UbicacionDeLaCorrida: string
{
    case Predio = 'predio';
    case Deposito = 'deposito';
}
