<?php

declare(strict_types=1);

namespace App\Modules\Predio\Domain\Enums;

/** Lo único que marca el receptor contra las fotos del caso (§6.2): lo que falta o está roto. */
enum TipoDiferencia: string
{
    case Falta = 'falta';
    case Rota = 'rota';
}
