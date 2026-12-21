<?php

declare(strict_types=1);

namespace App\Modules\Casos08\Application\Data;

use App\Modules\Casos08\Domain\Enums\EntePatente;

/** Los datos con los que se toma el vehículo (§6.11). Importes en centavos. */
final readonly class DatosDeEntrada
{
    public function __construct(
        public ?string $radicacionOrigen,
        public ?int $radicacionProvinciaId,
        public ?EntePatente $patenteEnte,
        public ?string $tipoGestion,
        public ?bool $llevaFactura,
        public bool $facturaDeterminada,
        public ?int $deudaPatentes,
        public ?int $deudaMultas,
    ) {}
}
