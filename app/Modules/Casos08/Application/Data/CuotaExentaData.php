<?php

declare(strict_types=1);

namespace App\Modules\Casos08\Application\Data;

use App\Modules\Casos08\Domain\Enums\TipoExencion;

final readonly class CuotaExentaData
{
    public int $centesimas;

    public function __construct(
        public string $cuota,
        public TipoExencion $tipo,
        int $parcial = 0,
    ) {
        $this->centesimas = $tipo->centesimas($parcial);
    }
}
