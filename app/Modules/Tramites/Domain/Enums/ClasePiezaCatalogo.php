<?php

declare(strict_types=1);

namespace App\Modules\Tramites\Domain\Enums;

/** Clasificación oficial impresa en el Anexo 04D: APC = autos, pick-ups y camiones; C = sólo camiones. */
enum ClasePiezaCatalogo: string
{
    case Apc = 'APC';
    case C = 'C';

    public function aplicaAuto(): bool
    {
        return $this === self::Apc;
    }

    public function aplicaCamioneta(): bool
    {
        return $this === self::Apc;
    }

    public function aplicaCamion(): bool
    {
        return true;
    }
}
