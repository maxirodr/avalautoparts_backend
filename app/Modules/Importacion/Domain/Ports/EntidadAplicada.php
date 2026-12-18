<?php

declare(strict_types=1);

namespace App\Modules\Importacion\Domain\Ports;

/** Qué quedó cargado por una fila (para `importaciones_filas.entidad` / `entidad_id`). */
final readonly class EntidadAplicada
{
    public function __construct(
        public string $entidad,
        public int $id,
    ) {}
}
