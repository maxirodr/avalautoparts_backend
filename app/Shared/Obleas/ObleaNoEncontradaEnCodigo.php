<?php

declare(strict_types=1);

namespace App\Shared\Obleas;

use DomainException;

/** El contenido escaneado no trae un número de oblea reconocible: hay que tipearlo (está impreso en la oblea). */
final class ObleaNoEncontradaEnCodigo extends DomainException
{
    public const string CODIGO = 'oblea_no_encontrada_en_codigo';

    public static function create(): self
    {
        return new self('El código escaneado no trae un número de oblea reconocible: tipealo.');
    }
}
