<?php

declare(strict_types=1);

namespace App\Modules\Ordenes\Application\Services;

use App\Modules\Ordenes\Contracts\OrdenesParametro;
use App\Modules\Ordenes\Domain\Enums\EstadoOrden;
use App\Modules\Ordenes\Domain\Models\OrdenDesarme;
use App\Modules\Ordenes\Domain\Rules\JornadaDeTrabajo;
use App\Shared\Calendario\CalendarioHabil;
use App\Shared\Parametros\Parametros;
use App\Shared\Parametros\ParametroSinValorException;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;

/**
 * Cuándo una orden «lleva demasiado tiempo esperando» (§6.5; criterio de éxito 2: «el sistema muestra las que llevan
 * tiempo sin avanzar»): sigue abierta pasados los minutos del parámetro desde que se pidió, contados solo dentro de la
 * franja de trabajo de los días hábiles (DH-40): la que se pidió a última hora no amanece demorada ni llena de avisos.
 * Sin minutos cargados, nada demora. El tablero sigue mostrando el tiempo real desde `pedida_at`.
 */
final readonly class Demoras
{
    public function __construct(
        private Parametros $parametros,
        private CalendarioHabil $calendario,
    ) {}

    /** Las pedidas antes de este momento ya esperaron demasiado; null si el cliente dejó el aviso sin definir. */
    public function limite(): ?CarbonImmutable
    {
        try {
            $minutos = $this->parametros->entero(OrdenesParametro::DemoraMinutosAviso);
        } catch (ParametroSinValorException) {
            return null;
        }

        return $minutos > 0 ? $this->jornada()->hace($minutos, CarbonImmutable::now()) : null;
    }

    /**
     * La franja que cargó el cliente. El panel valida cada hora al guardarla, pero no una contra la otra: si quedan
     * sin valor o la franja no abre antes de cerrar, se usa la de arranque en vez de dejar de avisar.
     */
    private function jornada(): JornadaDeTrabajo
    {
        $desde = $this->hora(OrdenesParametro::DemoraHorarioDesde);
        $hasta = $this->hora(OrdenesParametro::DemoraHorarioHasta);
        if (! JornadaDeTrabajo::valida($desde, $hasta)) {
            $desde = self::horaDeArranque(OrdenesParametro::DemoraHorarioDesde);
            $hasta = self::horaDeArranque(OrdenesParametro::DemoraHorarioHasta);
        }

        return new JornadaDeTrabajo($desde, $hasta, CalendarioHabil::ZONA_HORARIA, fn (CarbonImmutable $dia): bool => $this->calendario->esHabil($dia));
    }

    private function hora(OrdenesParametro $parametro): string
    {
        try {
            return $this->parametros->hora($parametro);
        } catch (ParametroSinValorException) {
            return self::horaDeArranque($parametro);
        }
    }

    private static function horaDeArranque(OrdenesParametro $parametro): string
    {
        return (string) $parametro->definicion()->valorInicial;
    }

    public function demorada(OrdenDesarme $orden, ?CarbonImmutable $limite): bool
    {
        return $limite !== null && $orden->estado->abierta() && $orden->pedida_at->lessThanOrEqualTo($limite);
    }

    /**
     * @param  Builder<OrdenDesarme>  $query
     * @return Builder<OrdenDesarme>
     */
    public function soloDemoradas(Builder $query): Builder
    {
        $limite = $this->limite();

        return $limite === null
            ? $query->whereRaw('1 = 0')
            : $query->whereIn('estado', EstadoOrden::abiertas())->where('pedida_at', '<=', $limite);
    }
}
