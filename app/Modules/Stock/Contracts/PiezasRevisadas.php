<?php

declare(strict_types=1);

namespace App\Modules\Stock\Contracts;

/**
 * Qué pasó con las piezas de un vehículo al cargar un renglón de la planilla del buscador (§10): cuántas quedaron
 * confirmadas o descartadas, cuántas ya estaban así, cuántas ya había revisado otra persona con otro resultado (no
 * se tocan) y cuántas dice la planilla que hay de más respecto de las que el vehículo tiene cargadas.
 */
final readonly class PiezasRevisadas
{
    public function __construct(
        public int $piezaId,
        public int $confirmadas,
        public int $descartadas,
        public int $sinCambio,
        public int $yaRevisadas,
        public int $sinCargar,
    ) {}
}
