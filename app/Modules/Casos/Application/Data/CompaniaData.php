<?php

declare(strict_types=1);

namespace App\Modules\Casos\Application\Data;

use App\Modules\Casos\Domain\Enums\Costo04c;

final readonly class CompaniaData
{
    /** @param  list<string>  $emails */
    public function __construct(
        public string $razonSocial,
        public ?string $cuit,
        public array $emails,
        public ?string $telefono,
        public ?string $direccion,
        public ?Costo04c $costo04c,
        public bool $activo,
    ) {}
}
