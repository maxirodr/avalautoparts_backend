<?php

declare(strict_types=1);

namespace App\Shared\Calendario;

use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;

/**
 * Días hábiles = lunes a viernes que no son feriado (tabla `feriados`), en hora de Argentina
 * (modelo de datos §12). Lo usan el reiterativo (§6.3) y las franjas de acceso.
 */
final class CalendarioHabil
{
    public const string ZONA_HORARIA = 'America/Argentina/Buenos_Aires';

    public function esHabil(CarbonInterface $momento): bool
    {
        $dia = CarbonImmutable::instance($momento)->setTimezone(self::ZONA_HORARIA);

        return ! $dia->isWeekend()
            && ! Feriado::query()->whereDate('fecha', $dia->toDateString())->exists();
    }

    /** El día hábil que cae `$dias` días hábiles después de `$desde` (sin contar `$desde`). */
    public function sumarDiasHabiles(CarbonInterface $desde, int $dias): CarbonImmutable
    {
        $dia = CarbonImmutable::instance($desde)->setTimezone(self::ZONA_HORARIA)->startOfDay();
        $feriados = $this->feriadosDesde($dia);
        $sumados = 0;

        while ($sumados < $dias) {
            $dia = $dia->addDay();

            if (! $dia->isWeekend() && ! isset($feriados[$dia->toDateString()])) {
                $sumados++;
            }
        }

        return $dia;
    }

    /** @return array<string, true> */
    private function feriadosDesde(CarbonImmutable $dia): array
    {
        $fechas = Feriado::query()
            ->whereDate('fecha', '>=', $dia->toDateString())
            ->pluck('fecha')
            ->map(static fn (mixed $fecha): string => CarbonImmutable::parse((string) $fecha)->toDateString());

        return array_fill_keys($fechas->all(), true);
    }
}
