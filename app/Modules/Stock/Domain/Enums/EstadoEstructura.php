<?php

declare(strict_types=1);

namespace App\Modules\Stock\Domain\Enums;

/** Qué fue de la parte del vehículo partido (§6.4): se guarda hasta que se compacta o se vende como corte. */
enum EstadoEstructura: string
{
    case Guardada = 'guardada';
    case Compactada = 'compactada';
    case VendidaComoCorte = 'vendida_como_corte';
}
