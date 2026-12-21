<?php

declare(strict_types=1);

namespace App\Modules\Tramites\Application\Data;

/** Una pieza que administración marca como recuperable, con su número grabado si lo cargó a mano. */
final readonly class PiezaDeclarada
{
    public function __construct(
        public string $piezaCatalogoUuid,
        public ?string $numeroGrabado = null,
    ) {}
}
