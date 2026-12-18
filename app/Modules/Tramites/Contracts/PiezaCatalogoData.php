<?php

declare(strict_types=1);

namespace App\Modules\Tramites\Contracts;

/** Una pieza del catálogo, para leer desde otros módulos. */
final readonly class PiezaCatalogoData
{
    public function __construct(
        public int $id,
        public string $uuid,
        public ?string $codigoOficial,
        public string $descripcion,
        public ?string $clase,
        public bool $aplicaAuto,
        public bool $aplicaCamioneta,
        public bool $aplicaCamion,
        public bool $requiereIngeniero,
        public bool $tieneNumeroGrabado,
        public ?string $condicionEntrega,
        public string $origen,
        public bool $activo,
    ) {}
}
