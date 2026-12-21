<?php

declare(strict_types=1);

namespace App\Modules\Tramites\Contracts;

use InvalidArgumentException;

/** Si el trámite ya deja desarmar el vehículo (§6.2, el resumen simple de los semáforos). Si no, el motivo para mostrar. */
final readonly class AptitudDelCaso
{
    private function __construct(
        public bool $apto,
        public ?string $motivo,
    ) {}

    public static function apto(): self
    {
        return new self(true, null);
    }

    public static function noApto(string $motivo): self
    {
        if (trim($motivo) === '') {
            throw new InvalidArgumentException('Un vehículo no apto necesita su motivo.');
        }

        return new self(false, $motivo);
    }
}
