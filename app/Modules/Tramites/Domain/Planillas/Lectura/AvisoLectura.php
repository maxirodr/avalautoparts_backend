<?php

declare(strict_types=1);

namespace App\Modules\Tramites\Domain\Planillas\Lectura;

/** Avisos de la planilla entera: no bloquean (el ente es la fuente), pero se muestran. */
enum AvisoLectura: string
{
    /** La planilla no trae ningún renglón de pieza. */
    case SinRenglones = 'sin_renglones';

    /** Los números no forman un bloque contiguo. */
    case BloqueNoContiguo = 'bloque_no_contiguo';

    /** Hay texto en la tabla que no se pudo asociar a ningún número. */
    case TextoSinUbicar = 'texto_sin_ubicar';
}
