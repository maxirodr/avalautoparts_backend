<?php

declare(strict_types=1);

namespace App\Modules\Casos\Domain\Ports;

use App\Shared\Exceptions\ReglaDeNegocioException;

final class FotoIlegible extends ReglaDeNegocioException
{
    public static function noEsImagen(): self
    {
        return new self('foto_ilegible', 'El archivo no es una foto que se pueda leer.');
    }
}
