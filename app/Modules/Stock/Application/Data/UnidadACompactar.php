<?php

declare(strict_types=1);

namespace App\Modules\Stock\Application\Data;

use App\Modules\Stock\Domain\Models\EstructuraVehiculo;

/** Lo que se compacta de una vez (§6.4, D-307): un vehículo entero, o una parte —chasis o cabina— del vehículo partido. */
final readonly class UnidadACompactar
{
    public function __construct(
        public int $casoId,
        public ?EstructuraVehiculo $parte = null,
    ) {}

    public function clave(): string
    {
        return self::claveDe($this->casoId, $this->parte?->id);
    }

    public static function claveDe(int $casoId, ?int $estructuraId): string
    {
        return $casoId.':'.($estructuraId ?? 0);
    }
}
