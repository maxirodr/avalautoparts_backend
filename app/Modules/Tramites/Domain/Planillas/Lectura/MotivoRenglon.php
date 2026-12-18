<?php

declare(strict_types=1);

namespace App\Modules\Tramites\Domain\Planillas\Lectura;

/** Por qué un renglón de la planilla no quedó listo. El valor es un código estable. */
enum MotivoRenglon: string
{
    /** El número no es de ningún formato de oblea. */
    case NumeroInvalido = 'numero_invalido';

    /** Es una oblea, pero no del formato que trae esta planilla (04D: 10 dígitos; IPV: 2 letras + 8). */
    case FormatoInesperado = 'formato_inesperado';

    /** Dos renglones con la misma oblea (comparada sin ceros): nunca se fusionan solos. */
    case ObleaRepetida = 'oblea_repetida';

    /** El número no tiene descripción al lado. */
    case SinDescripcion = 'sin_descripcion';

    /** La descripción no corresponde a ninguna pieza del catálogo ni a un alias. */
    case DescripcionSinCorrespondencia = 'descripcion_sin_correspondencia';

    /** La descripción corresponde a más de una pieza del catálogo. */
    case DescripcionAmbigua = 'descripcion_ambigua';

    /** El PDF trae un carácter ilegible en la descripción: hay sugerencia, la confirma una persona. */
    case CaracterIlegible = 'caracter_ilegible';

    /** La pieza del catálogo no está activa (Aval no la pide hoy). */
    case PiezaNoPedida = 'pieza_no_pedida';

    public function esError(): bool
    {
        return match ($this) {
            self::NumeroInvalido, self::FormatoInesperado, self::ObleaRepetida => true,
            default => false,
        };
    }
}
