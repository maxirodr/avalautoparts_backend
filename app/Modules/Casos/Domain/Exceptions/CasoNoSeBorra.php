<?php

declare(strict_types=1);

namespace App\Modules\Casos\Domain\Exceptions;

use LogicException;

/** Invariante 1: el caso se anula, nunca se borra (§6.1). Error de programación, no del usuario. */
final class CasoNoSeBorra extends LogicException
{
    public function __construct()
    {
        parent::__construct('Un caso no se borra: se anula y conserva su RP.');
    }
}
