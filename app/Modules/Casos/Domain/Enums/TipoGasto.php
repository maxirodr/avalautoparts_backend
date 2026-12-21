<?php

declare(strict_types=1);

namespace App\Modules\Casos\Domain\Enums;

/** Los gastos del vehículo (§6.1): traslado, trámite y reparación. */
enum TipoGasto: string
{
    case Traslado = 'traslado';
    case Tramite = 'tramite';
    case Reparacion = 'reparacion';

    public function etiqueta(): string
    {
        return match ($this) {
            self::Traslado => 'Traslado',
            self::Tramite => 'Trámite',
            self::Reparacion => 'Reparación',
        };
    }
}
