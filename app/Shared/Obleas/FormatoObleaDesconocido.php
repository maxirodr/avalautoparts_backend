<?php

declare(strict_types=1);

namespace App\Shared\Obleas;

use DomainException;

/** El número leído no corresponde a ningún formato de oblea registrado: la fila va a revisión, no se fuerza. */
final class FormatoObleaDesconocido extends DomainException
{
    public const string CODIGO = 'formato_oblea_desconocido';

    public static function para(string $leido): self
    {
        return new self("El número [{$leido}] no tiene un formato de oblea conocido.");
    }
}
