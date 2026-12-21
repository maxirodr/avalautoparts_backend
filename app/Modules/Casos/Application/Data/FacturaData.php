<?php

declare(strict_types=1);

namespace App\Modules\Casos\Application\Data;

use Carbon\CarbonImmutable;

final readonly class FacturaData
{
    /** @param  array<string, int|null>  $casos  uuid del caso => importe asignado en centavos, si se sabe */
    public function __construct(
        public ?string $companiaUuid,
        public ?string $emisor,
        public string $tipoComprobante,
        public string $numero,
        public CarbonImmutable $fecha,
        public int $importeTotal,
        public bool $sinDetalle,
        public array $casos,
    ) {}
}
