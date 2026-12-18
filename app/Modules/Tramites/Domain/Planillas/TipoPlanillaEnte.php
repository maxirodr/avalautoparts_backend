<?php

declare(strict_types=1);

namespace App\Modules\Tramites\Domain\Planillas;

use App\Shared\Obleas\Formatos\FormatoEtiqueta04d;
use App\Shared\Obleas\Formatos\FormatoNuevo;

/** Las planillas del ente que el sistema sabe leer, una por circuito de baja (ADR-009 §2). */
enum TipoPlanillaEnte: string
{
    /** Baja física: "Planilla de individualización de autopartes autorizadas". */
    case Baja04d = 'fisica_04d';

    /** Baja digital: "Listado de piezas recuperadas". */
    case Ipv = 'digital_ipv';

    /** Clave del formato de oblea que trae cada renglón. */
    public function formatoDeOblea(): string
    {
        return match ($this) {
            self::Baja04d => FormatoEtiqueta04d::CLAVE,
            self::Ipv => FormatoNuevo::CLAVE,
        };
    }
}
