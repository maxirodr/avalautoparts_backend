<?php

declare(strict_types=1);

namespace App\Modules\Predio\Domain\Exceptions;

use App\Modules\Predio\Domain\Rules\TopeDeLugar;
use App\Shared\Exceptions\ReglaDeNegocioException;

final class LugarLlenoException extends ReglaDeNegocioException
{
    public static function por(string $regla, string $lugar): self
    {
        return new self($regla, $regla === TopeDeLugar::ZONA_LLENA
            ? "La zona de {$lugar} está llena. Elegí otro sector."
            : "El sector {$lugar} está lleno. Elegí otro.");
    }
}
