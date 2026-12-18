<?php

declare(strict_types=1);

namespace App\Modules\Tramites\Domain\Catalogo;

enum ResultadoCorrespondencia: string
{
    /** El nombre (o un alias) coincide con una sola pieza. */
    case Encontrada = 'encontrada';

    /** Coincide con más de una pieza: elige una persona. */
    case Ambigua = 'ambigua';

    /** No coincide con ninguna: elige una persona (y puede guardarlo como alias). */
    case SinCorrespondencia = 'sin_correspondencia';

    /** El PDF trae un carácter ilegible: hay una sugerencia, pero la confirma una persona. */
    case CaracterIlegible = 'caracter_ilegible';
}
