<?php

declare(strict_types=1);

namespace App\Modules\Casos\Application\Data;

final readonly class TramitadorData
{
    public function __construct(
        public string $nombre,
        public string $email,
        public ?string $telefono,
        public bool $activo,
    ) {}
}
