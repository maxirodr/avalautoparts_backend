<?php

declare(strict_types=1);

namespace App\Modules\Predio\Contracts;

/** Lo que otro módulo necesita de una ubicación: su id (para la FK), su uuid (para la API) y su nombre. */
final readonly class UbicacionResumen
{
    public function __construct(
        public int $id,
        public string $uuid,
        public string $nombre,
    ) {}
}
