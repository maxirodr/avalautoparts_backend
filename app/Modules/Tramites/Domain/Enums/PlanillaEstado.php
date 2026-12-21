<?php

declare(strict_types=1);

namespace App\Modules\Tramites\Domain\Enums;

/** Qué se hizo con la planilla subida (§6.3). */
enum PlanillaEstado: string
{
    /** Leída y guardada: todavía no cargó nada. */
    case Leida = 'leida';

    /** Todos sus renglones pasaron al stock. */
    case Aplicada = 'aplicada';

    /** Pasó lo que estaba listo; quedan renglones sin resolver. */
    case ConErrores = 'con_errores';
}
