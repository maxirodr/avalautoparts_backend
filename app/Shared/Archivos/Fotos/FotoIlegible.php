<?php

declare(strict_types=1);

namespace App\Shared\Archivos\Fotos;

use App\Shared\Exceptions\ReglaDeNegocioException;

final class FotoIlegible extends ReglaDeNegocioException
{
    public static function noEsImagen(): self
    {
        return new self('foto_ilegible', 'El archivo no es una foto que se pueda leer.');
    }

    public static function recorteAfuera(): self
    {
        return new self('foto_recorte_invalido', 'El encuadre elegido se sale de la foto.');
    }
}
