<?php

declare(strict_types=1);

namespace App\Modules\Predio\Domain\Rules;

/**
 * Cada zona y cada sector tiene su tope propio y se verifican los dos (§6.2, D-246, DM-09):
 * un sector lleno no se puede elegir, y tampoco uno de una zona llena.
 * La ubicación provisoria (donde se descarga) puede no tener tope y no cuenta para el de la zona:
 * es un lugar de paso, no la capacidad planificada.
 */
final class TopeDeLugar
{
    public const string SECTOR_LLENO = 'sector_lleno';

    public const string ZONA_LLENA = 'zona_llena';

    /** Devuelve qué tope se pasaría al sumar un vehículo, o null si entra. */
    public static function excedido(
        ?int $topeSector,
        int $ocupadosSector,
        bool $esProvisorio,
        int $topeZona,
        int $ocupadosZona,
    ): ?string {
        if ($topeSector !== null && $ocupadosSector >= $topeSector) {
            return self::SECTOR_LLENO;
        }

        if (! $esProvisorio && $ocupadosZona >= $topeZona) {
            return self::ZONA_LLENA;
        }

        return null;
    }

    public static function libres(?int $tope, int $ocupados): ?int
    {
        return $tope === null ? null : max($tope - $ocupados, 0);
    }
}
