<?php

declare(strict_types=1);

namespace App\Modules\Identidad\Application\Data;

final readonly class CredencialesData
{
    public function __construct(
        public string $usuario,
        #[\SensitiveParameter] public string $password,
        public string $sucursalUuid,
    ) {}
}
