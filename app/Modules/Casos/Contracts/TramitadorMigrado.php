<?php

declare(strict_types=1);

namespace App\Modules\Casos\Contracts;

final readonly class TramitadorMigrado
{
    public function __construct(
        public string $nombre,
        public string $email,
        public ?string $telefono,
    ) {}
}
