<?php

declare(strict_types=1);

namespace App\Modules\Casos\Contracts;

/** Un transporte o grúa del sistema actual. `propio` null = la planilla no lo informa. */
final readonly class TransporteMigrado
{
    /** @param  list<string>  $emails */
    public function __construct(
        public string $razonSocial,
        public ?string $cuit,
        public array $emails,
        public ?string $telefono,
        public ?string $direccion,
        public ?bool $propio,
    ) {}
}
