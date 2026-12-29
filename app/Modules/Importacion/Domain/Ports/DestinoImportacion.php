<?php

declare(strict_types=1);

namespace App\Modules\Importacion\Domain\Ports;

use App\Modules\Importacion\Domain\Exceptions\FilaRechazadaException;

/**
 * La mitad que escribe de un importador: aplica una fila ya validada en el módulo dueño,
 * siempre a través de su Contract. Tiene que ser idempotente: aplicar dos veces la misma fila
 * (o la misma entidad de otro archivo) devuelve lo ya cargado, no duplica.
 */
interface DestinoImportacion
{
    /**
     * @param  array<string, scalar|list<string>|null>  $normalizados
     *
     * @throws FilaRechazadaException si la fila no se puede cargar (queda en el informe)
     */
    public function aplicar(array $normalizados, ContextoDeCorrida $corrida): EntidadAplicada;
}
