<?php

declare(strict_types=1);

namespace App\Modules\Ordenes\Application\Services;

use App\Modules\Ordenes\Contracts\OrdenesParametro;
use App\Modules\Ordenes\Domain\Enums\EstadoOrden;
use App\Modules\Ordenes\Domain\Models\OrdenDesarme;
use App\Shared\Parametros\Parametros;
use App\Shared\Parametros\ParametroSinValorException;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;

/**
 * Cuándo una orden «lleva demasiado tiempo esperando» (§6.5; criterio de éxito 2: «el sistema muestra las que llevan
 * tiempo sin avanzar»): sigue abierta pasados los minutos del parámetro desde que se pidió. Sin valor, nada demora.
 */
final readonly class Demoras
{
    public function __construct(private Parametros $parametros) {}

    /** Las pedidas antes de este momento ya esperaron demasiado; null si el cliente dejó el aviso sin definir. */
    public function limite(): ?CarbonImmutable
    {
        try {
            $minutos = $this->parametros->entero(OrdenesParametro::DemoraMinutosAviso);
        } catch (ParametroSinValorException) {
            return null;
        }

        return $minutos > 0 ? CarbonImmutable::now()->subMinutes($minutos) : null;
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
