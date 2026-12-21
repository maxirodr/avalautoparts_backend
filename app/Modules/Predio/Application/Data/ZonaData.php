<?php

declare(strict_types=1);

namespace App\Modules\Predio\Application\Data;

/** Alta o edición de una zona. `tope` null al crear = el valor inicial del parámetro. */
final readonly class ZonaData
{
    public function __construct(
        public string $letra,
        public ?string $nombre,
        public ?int $tope,
        public bool $activo = true,
        public ?int $orden = null,
    ) {}
}
