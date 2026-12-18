<?php

declare(strict_types=1);

namespace App\Modules\Casos\Contracts;

/** Una compañía (aseguradora) tal como viene del sistema actual, ya validada. */
final readonly class CompaniaMigrada
{
    /** @param  list<string>  $emails */
    public function __construct(
        public string $razonSocial,
        public ?string $cuit,
        public array $emails,
        public ?string $telefono,
        public ?string $direccion,
    ) {}
}
