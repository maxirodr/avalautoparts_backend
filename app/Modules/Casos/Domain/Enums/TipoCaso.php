<?php

declare(strict_types=1);

namespace App\Modules\Casos\Domain\Enums;

/** El tipo de caso, como lo registran hoy (§6.1): 04D, IPV, 04C, 04CAM y 08. */
enum TipoCaso: string
{
    case Baja04d = 'baja_04d';
    case Ipv = 'ipv';
    case Baja04c = 'baja_04c';
    case Baja04cam = 'baja_04cam';
    case Formulario08 = 'formulario_08';

    public function etiqueta(): string
    {
        return match ($this) {
            self::Baja04d => '04D',
            self::Ipv => 'IPV',
            self::Baja04c => '04C',
            self::Baja04cam => '04CAM',
            self::Formulario08 => '08',
        };
    }

    /**
     * Los formularios de baja que lleva y "cuál es cuál" (§6.1): el 04CAM lleva dos 04, uno del chasis y otro
     * del motor. El 08 no lleva formulario de baja (vuelve al circuito de baja solo si se decide desarmarlo).
     *
     * @return list<ParteFormulario>
     */
    public function partesDeFormulario(): array
    {
        return match ($this) {
            self::Baja04cam => [ParteFormulario::Chasis, ParteFormulario::Motor],
            self::Formulario08 => [],
            default => [ParteFormulario::Vehiculo],
        };
    }

    public function tipoFormulario(): ?TipoFormulario
    {
        return match ($this) {
            self::Baja04d => TipoFormulario::F04d,
            self::Ipv => TipoFormulario::Ipv,
            self::Baja04c, self::Baja04cam => TipoFormulario::F04,
            self::Formulario08 => null,
        };
    }

    /** En los 04C y los 04CAM las piezas que salen quedan sin documentación por su origen (§6.4). */
    public function sinDocumentacionPorOrigen(): bool
    {
        return $this === self::Baja04c || $this === self::Baja04cam;
    }

    public function es08(): bool
    {
        return $this === self::Formulario08;
    }
}
