<?php

declare(strict_types=1);

namespace App\Modules\Stock\Domain\Enums;

/** Estantería o "sector con nombre" del depósito de autopartes (§6.4); el segundo guarda un chasis (E2). */
enum TipoEstanteria: string
{
    case Estanteria = 'estanteria';
    case SectorDeposito = 'sector_deposito';
}
