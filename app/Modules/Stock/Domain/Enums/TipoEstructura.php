<?php

declare(strict_types=1);

namespace App\Modules\Stock\Domain\Enums;

/** Las dos partes de un vehículo partido (§6.4, D-281). La cabina solo existe en camionetas y camiones (D-307). */
enum TipoEstructura: string
{
    case Chasis = 'chasis';
    case Cabina = 'cabina';

    /** Tipos de vehículo (Casos) que llevan cabina. */
    public const array VEHICULOS_CON_CABINA = ['camioneta', 'camion'];

    public static function aplicaCabina(?string $tipoVehiculo): bool
    {
        return in_array($tipoVehiculo, self::VEHICULOS_CON_CABINA, true);
    }

    public function nombre(): string
    {
        return match ($this) {
            self::Chasis => 'Chasis',
            self::Cabina => 'Cabina',
        };
    }

    public function enDonde(): string
    {
        return match ($this) {
            self::Chasis => 'el chasis',
            self::Cabina => 'la cabina',
        };
    }
}
