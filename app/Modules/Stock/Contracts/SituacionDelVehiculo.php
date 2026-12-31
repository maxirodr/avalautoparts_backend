<?php

declare(strict_types=1);

namespace App\Modules\Stock\Contracts;

/**
 * Cómo está un vehículo para quien organiza los movimientos (§6.1): si está partido y en qué partes, y si ya se decidió
 * compactarlo (`compactacion` del vehículo entero: `esperando_autorizacion`, `marcada` o `retirada`; null si no).
 */
final readonly class SituacionDelVehiculo
{
    /** @param  list<ParteDelVehiculo>  $partes */
    public function __construct(
        public int $casoId,
        public array $partes,
        public ?string $compactacion,
    ) {}

    public function estaPartido(): bool
    {
        return $this->partes !== [];
    }

    public function parte(string $uuid): ?ParteDelVehiculo
    {
        foreach ($this->partes as $parte) {
            if ($parte->uuid === $uuid) {
                return $parte;
            }
        }

        return null;
    }

    /** Lo que ya está marcado o esperando para compactar, del vehículo entero o de esa parte. */
    public function compactacionDe(?int $estructuraId): ?string
    {
        if ($estructuraId === null) {
            return $this->compactacion;
        }
        foreach ($this->partes as $parte) {
            if ($parte->id === $estructuraId) {
                return $parte->compactacion;
            }
        }

        return null;
    }
}
