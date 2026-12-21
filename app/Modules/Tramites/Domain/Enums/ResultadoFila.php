<?php

declare(strict_types=1);

namespace App\Modules\Tramites\Domain\Enums;

use App\Modules\Tramites\Domain\Planillas\Lectura\EstadoRenglon;

/** En qué quedó cada renglón de la planilla del ente (ADR-009 §4). El valor es un código estable. */
enum ResultadoFila: string
{
    case Ok = 'ok';
    case CodigoDesconocido = 'codigo_desconocido';
    case NoDeclarada = 'no_declarada';
    case PiezaNoPedida = 'pieza_no_pedida';
    case PiezaRepetida = 'pieza_repetida';
    case NumeroInvalido = 'numero_invalido';
    case ObleaDuplicada = 'oblea_duplicada';
    case ObleaSinStock = 'oblea_sin_stock';
    case PiezaConOtraOblea = 'pieza_con_otra_oblea';

    /** Lo que hay que revisar lo resuelve una persona eligiendo la pieza; un error, no. */
    public function grupo(): EstadoRenglon
    {
        return match ($this) {
            self::Ok => EstadoRenglon::Listo,
            self::CodigoDesconocido, self::NoDeclarada, self::PiezaNoPedida, self::PiezaRepetida => EstadoRenglon::ARevisar,
            default => EstadoRenglon::ConError,
        };
    }
}
