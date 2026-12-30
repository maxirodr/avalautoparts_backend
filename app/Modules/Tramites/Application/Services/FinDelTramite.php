<?php

declare(strict_types=1);

namespace App\Modules\Tramites\Application\Services;

use App\Modules\Tramites\Contracts\TramitesParametro;
use App\Shared\Calendario\CalendarioHabil;
use App\Shared\Parametros\Parametros;
use Carbon\CarbonImmutable;

/**
 * La fecha de fin de trámite y lo que se calcula con ella (§6.3): desde ahí corren los días para vender las piezas.
 * El plazo con que se calculó queda anotado: cambiarlo después no mueve los vencimientos que ya estaban.
 */
final readonly class FinDelTramite
{
    public function __construct(private Parametros $parametros) {}

    /** @return array{fecha_fin_tramite: string, vence_tramite_at: CarbonImmutable, plazo_dias_aplicado: int} */
    public function columnas(CarbonImmutable $fecha): array
    {
        $plazo = $this->parametros->dias(TramitesParametro::PlazoFinTramiteDias);

        return [
            'fecha_fin_tramite' => $fecha->toDateString(),
            'vence_tramite_at' => CarbonImmutable::parse($fecha->toDateString(), CalendarioHabil::ZONA_HORARIA)->addDays($plazo)->utc(),
            'plazo_dias_aplicado' => $plazo,
        ];
    }
}
