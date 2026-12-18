<?php

declare(strict_types=1);

namespace App\Modules\Importacion\Domain\Exceptions;

use App\Modules\Importacion\Domain\Esquemas\Motivo;
use DomainException;

/** El destino rechaza una fila al aplicarla (p. ej. su compañía no existe): la fila queda en el informe, no a medias. */
final class FilaRechazadaException extends DomainException
{
    public function __construct(public readonly Motivo $motivo)
    {
        parent::__construct($motivo->detalle);
    }
}
