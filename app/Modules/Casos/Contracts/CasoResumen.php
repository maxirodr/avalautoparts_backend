<?php

declare(strict_types=1);

namespace App\Modules\Casos\Contracts;

/**
 * Lo que otro módulo necesita del caso (el resumen que ve el receptor al identificarlo, §6.2). `rp` es null solo en el
 * "por identificar". `tipoCaso`, `estado` y `tipoVehiculo` son los valores estables (`baja_04d`, `activo`, `auto`).
 */
final readonly class CasoResumen
{
    public function __construct(
        public int $id,
        public string $uuid,
        public ?int $rp,
        public ?string $tipoCaso,
        public ?string $variante08,
        public string $estado,
        public ?string $dominio,
        public ?string $marca,
        public ?string $modelo,
        public ?string $submodelo,
        public ?int $anio,
        public ?string $tipoVehiculo,
        public ?string $numeroChasis,
        public ?int $companiaId,
        public bool $complicado,
    ) {}
}
