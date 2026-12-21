<?php

declare(strict_types=1);

namespace App\Modules\Casos\Application\Data;

use App\Modules\Casos\Domain\Enums\ParteFormulario;

final readonly class FormularioData
{
    public function __construct(
        public ParteFormulario $parte,
        public ?string $numeroFormulario,
        public ?string $numeroControl,
        public ?string $numeroCertificadoBaja,
        public ?string $numeroTramite,
        public ?string $fecha,
    ) {}
}
