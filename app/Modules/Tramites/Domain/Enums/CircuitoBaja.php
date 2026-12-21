<?php

declare(strict_types=1);

namespace App\Modules\Tramites\Domain\Enums;

use App\Modules\Tramites\Domain\Planillas\TipoPlanillaEnte;

/**
 * Los dos circuitos de la baja (§6.3): los dos son camino principal y administración elige caso por caso.
 * Lo que cambia entre uno y otro vive acá.
 */
enum CircuitoBaja: string
{
    /** Formulario en papel; las obleas las emite el ente por cada baja. */
    case Fisica04d = 'fisica_04d';

    /** Trámite en el sistema del ente; las obleas salen del stock propio. */
    case DigitalIpv = 'digital_ipv';

    /** El circuito con el que nace el trámite. Los otros tipos de caso no llevan trámite de piezas ante el ente. */
    public static function delTipoDeCaso(?string $tipoCaso): ?self
    {
        return match ($tipoCaso) {
            'baja_04d' => self::Fisica04d,
            'ipv' => self::DigitalIpv,
            default => null,
        };
    }

    public function tipoDePlanilla(): TipoPlanillaEnte
    {
        return match ($this) {
            self::Fisica04d => TipoPlanillaEnte::Baja04d,
            self::DigitalIpv => TipoPlanillaEnte::Ipv,
        };
    }

    public function usaStockPropio(): bool
    {
        return $this === self::DigitalIpv;
    }
}
