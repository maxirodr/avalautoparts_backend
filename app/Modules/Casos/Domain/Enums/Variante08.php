<?php

declare(strict_types=1);

namespace App\Modules\Casos\Domain\Enums;

/**
 * Las variantes del 08 (§6.1). "Pago por diferencia facturado" no es una variante: es el pago por diferencia que
 * lleva factura (Casos08, DM-10).
 */
enum Variante08: string
{
    case RecuperoRobo = 'recupero_robo';
    case PagoDiferencia = 'pago_diferencia';

    public function etiqueta(): string
    {
        return match ($this) {
            self::RecuperoRobo => 'Recupero de robo',
            self::PagoDiferencia => 'Pago por diferencia',
        };
    }
}
