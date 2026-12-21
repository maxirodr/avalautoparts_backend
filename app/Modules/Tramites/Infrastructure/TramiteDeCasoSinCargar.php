<?php

declare(strict_types=1);

namespace App\Modules\Tramites\Infrastructure;

use App\Modules\Tramites\Contracts\AptitudDelCaso;
use App\Modules\Tramites\Contracts\TramiteDeCaso;

/**
 * TODO(Tramites — E1-TRA-04): reemplazar por la que lee el semáforo cuando exista la tabla `tramites`.
 * Hasta entonces no hay ningún trámite finalizado en el sistema: nadie está apto, y se dice por qué.
 */
final class TramiteDeCasoSinCargar implements TramiteDeCaso
{
    public function aptitud(int $casoId): AptitudDelCaso
    {
        return AptitudDelCaso::noApto('El trámite de baja todavía no figura finalizado.');
    }
}
