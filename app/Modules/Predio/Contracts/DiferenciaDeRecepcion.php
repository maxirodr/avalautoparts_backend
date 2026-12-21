<?php

declare(strict_types=1);

namespace App\Modules\Predio\Contracts;

/** Una pieza que no llegó como se esperaba (§6.2). `tipo`: `falta` o `rota`. `quedan`: cuántas buenas llegaron. */
final readonly class DiferenciaDeRecepcion
{
    public function __construct(
        public string $piezaCatalogoUuid,
        public string $tipo,
        public int $quedan,
        public ?string $comentario = null,
    ) {}
}
