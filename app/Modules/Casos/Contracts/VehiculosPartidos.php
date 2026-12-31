<?php

declare(strict_types=1);

namespace App\Modules\Casos\Contracts;

/**
 * Si el vehículo ya se partió en chasis y cabina (§6.4, D-281). Lo implementa Stock, que es el dueño de las partes:
 * Casos no depende de él. Lo usa la ficha para no dejar cambiar el tipo de un vehículo partido: la cabina solo existe
 * en camionetas y camiones, y un vehículo que ya tiene sus partes no puede pasar a ser otra cosa.
 */
interface VehiculosPartidos
{
    public function estaPartido(int $casoId): bool;
}
