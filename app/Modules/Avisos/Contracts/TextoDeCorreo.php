<?php

declare(strict_types=1);

namespace App\Modules\Avisos\Contracts;

final readonly class TextoDeCorreo
{
    public function __construct(
        public string $asunto,
        public string $cuerpo,
    ) {}
}
