<?php

declare(strict_types=1);

namespace App\Modules\Casos\Contracts;

final readonly class TramitadorDeCompania
{
    public function __construct(
        public int $id,
        public string $nombre,
        public string $email,
        public bool $activo,
    ) {}
}
