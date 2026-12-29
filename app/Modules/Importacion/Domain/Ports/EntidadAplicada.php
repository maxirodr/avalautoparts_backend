<?php

declare(strict_types=1);

namespace App\Modules\Importacion\Domain\Ports;

use App\Modules\Importacion\Domain\Esquemas\Motivo;

/**
 * Qué quedó cargado por una fila (para `importaciones_filas.entidad` / `entidad_id`) y lo que hay que revisar
 * aunque haya entrado (un sector por encima del tope, un `Tipo Stock` que contradice la oblea…).
 */
final readonly class EntidadAplicada
{
    /** @param  list<Motivo>  $avisos */
    public function __construct(
        public string $entidad,
        public int $id,
        public array $avisos = [],
    ) {}
}
