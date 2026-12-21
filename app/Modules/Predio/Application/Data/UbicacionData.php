<?php

declare(strict_types=1);

namespace App\Modules\Predio\Application\Data;

use App\Modules\Predio\Contracts\FuncionUbicacion;
use App\Modules\Predio\Domain\Enums\TipoUbicacion;

/** Alta o edición de una ubicación: las cinco y los depósitos de terceros, con sus funciones editables (§6.4). */
final readonly class UbicacionData
{
    /** @param  list<FuncionUbicacion>  $funciones */
    public function __construct(
        public string $nombre,
        public TipoUbicacion $tipo,
        public ?string $direccion,
        public bool $activo,
        public array $funciones,
        public ?int $orden = null,
    ) {}
}
