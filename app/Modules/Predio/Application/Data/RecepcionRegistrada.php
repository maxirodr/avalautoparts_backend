<?php

declare(strict_types=1);

namespace App\Modules\Predio\Application\Data;

use App\Modules\Predio\Domain\Models\Recepcion;

/** `nueva` = false cuando el celular reenvió algo que ya había llegado. */
final readonly class RecepcionRegistrada
{
    public function __construct(
        public Recepcion $recepcion,
        public bool $nueva,
    ) {}
}
