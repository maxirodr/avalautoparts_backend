<?php

declare(strict_types=1);

namespace App\Modules\Predio\Application\Data;

/**
 * Alta o edición de un sector. `tope` null al crear un sector común = el valor inicial del parámetro;
 * la ubicación provisoria puede quedarse sin tope.
 */
final readonly class SectorData
{
    public function __construct(
        public ?int $numero,
        public ?string $nombre,
        public bool $esProvisorio,
        public ?int $tope,
        public bool $activo = true,
    ) {}
}
