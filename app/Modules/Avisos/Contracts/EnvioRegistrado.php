<?php

declare(strict_types=1);

namespace App\Modules\Avisos\Contracts;

use Carbon\CarbonImmutable;

/** `estado`: pendiente, enviado o fallido. */
final readonly class EnvioRegistrado
{
    public function __construct(
        public string $asunto,
        public string $cuerpo,
        public string $email,
        public string $estado,
        public CarbonImmutable $creadoAt,
        public ?CarbonImmutable $enviadoAt,
    ) {}
}
