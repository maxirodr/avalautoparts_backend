<?php

declare(strict_types=1);

namespace App\Modules\Casos\Contracts;

/** Un modelo con su marca, tal como figura en las listas del cliente (§6.1). Para elegirlo o mostrarlo desde otro módulo. */
final readonly class ModeloDeVehiculo
{
    public function __construct(
        public int $marcaId,
        public string $marca,
        public int $modeloId,
        public string $modelo,
    ) {}
}
