<?php

declare(strict_types=1);

namespace App\Modules\Tramites\Domain\Enums;

/** Del listado oficial del ente, o propia de Aval (cubiertas, llantas…: sin oblea). */
enum OrigenPiezaCatalogo: string
{
    case Oficial = 'oficial';
    case Propia = 'propia';
}
