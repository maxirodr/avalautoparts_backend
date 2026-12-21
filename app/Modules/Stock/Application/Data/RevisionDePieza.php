<?php

declare(strict_types=1);

namespace App\Modules\Stock\Application\Data;

use App\Modules\Stock\Domain\Enums\ConfirmacionPieza;
use App\Modules\Stock\Domain\Enums\EstadoConservacion;

/** Lo que alguien vio de una pieza sugerida: está (confirmada) o no está (descartada), y en qué estado. */
final readonly class RevisionDePieza
{
    public function __construct(
        public string $piezaUuid,
        public ConfirmacionPieza $resultado,
        public ?EstadoConservacion $estadoConservacion = null,
        public ?string $observacion = null,
    ) {}
}
