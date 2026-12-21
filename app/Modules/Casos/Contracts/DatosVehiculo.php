<?php

declare(strict_types=1);

namespace App\Modules\Casos\Contracts;

/** Qué vehículo es, para buscar sus piezas (§6.4): marca, modelo, versión, año y combustible. Sin datos económicos. */
final readonly class DatosVehiculo
{
    public function __construct(
        public int $casoId,
        public string $casoUuid,
        public ?int $rp,
        public ?string $dominio,
        public ?int $marcaId,
        public ?string $marca,
        public ?int $modeloId,
        public ?string $modelo,
        public ?string $version,
        public ?int $anio,
        public ?string $combustible,
        public ?string $tipoVehiculo,
    ) {}
}
