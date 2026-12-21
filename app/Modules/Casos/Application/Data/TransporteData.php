<?php

declare(strict_types=1);

namespace App\Modules\Casos\Application\Data;

final readonly class TransporteData
{
    /** @param  list<string>  $emails */
    public function __construct(
        public string $razonSocial,
        public ?string $cuit,
        public bool $propio,
        public array $emails,
        public ?string $telefono,
        public ?string $direccion,
        public bool $activo,
    ) {}
}
