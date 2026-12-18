<?php

declare(strict_types=1);

namespace App\Modules\Casos\Domain\Ports;

use App\Shared\Exceptions\ReglaDeNegocioException;

final class FotoIlegible extends ReglaDeNegocioException
{
    public static function formatoNoSoportado(): self
    {
        return new self('foto_formato_no_soportado', 'No se pudo leer la foto en ese formato. Convertila a JPG y volvé a subirla.');
    }

    public static function noEsImagen(): self
    {
        return new self('foto_ilegible', 'El archivo no es una foto que se pueda leer.');
    }
}
