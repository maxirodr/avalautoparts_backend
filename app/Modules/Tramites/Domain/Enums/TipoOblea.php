<?php

declare(strict_types=1);

namespace App\Modules\Tramites\Domain\Enums;

/** Los tipos de oblea que conviven (§6.3): las históricas y las nuevas, provisorias y definitivas. */
enum TipoOblea: string
{
    case Historica = 'historica';
    case Provisoria = 'provisoria';
    case Definitiva = 'definitiva';
}
