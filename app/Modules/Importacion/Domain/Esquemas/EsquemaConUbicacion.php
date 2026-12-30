<?php

declare(strict_types=1);

namespace App\Modules\Importacion\Domain\Esquemas;

use App\Modules\Importacion\Domain\Enums\UbicacionDeLaCorrida;

/** Un esquema cuya corrida es de un lugar: no se puede subir sin elegirlo. */
interface EsquemaConUbicacion
{
    public function ubicacion(): UbicacionDeLaCorrida;
}
