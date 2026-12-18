<?php

declare(strict_types=1);

namespace App\Modules\Identidad\Domain\Exceptions;

use RuntimeException;

/** Respuesta única para usuario inexistente, contraseña mala o persona desactivada: no se enumeran usuarios. */
final class CredencialesInvalidas extends RuntimeException
{
    public function __construct()
    {
        parent::__construct('El usuario o la contraseña no son correctos.');
    }
}
