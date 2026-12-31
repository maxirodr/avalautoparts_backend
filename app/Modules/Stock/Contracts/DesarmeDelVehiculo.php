<?php

declare(strict_types=1);

namespace App\Modules\Stock\Contracts;

/**
 * Cuánto se desarmó de un vehículo, con lo cargado en él (§6.5): de sus piezas, cuántas siguen puestas y cuántas ya
 * salieron (desarmadas sin guardar, en un depósito o viajando, entregadas o dadas de baja). Las descartadas no cuentan:
 * nunca estuvieron. Las cinco cantidades suman `total`.
 */
final readonly class DesarmeDelVehiculo
{
    private const int CIEN = 100;

    public function __construct(
        public int $casoId,
        public int $total,
        public int $puestas,
        public int $desarmadas,
        public int $enDeposito,
        public int $entregadas,
        public int $dadasDeBaja,
    ) {}

    /** De 0 a 100: qué parte de lo cargado ya no está en el vehículo. */
    public function porcentaje(): int
    {
        return $this->total === 0 ? 0 : (int) round(($this->total - $this->puestas) * self::CIEN / $this->total);
    }
}
