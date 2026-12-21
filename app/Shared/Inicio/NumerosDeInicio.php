<?php

declare(strict_types=1);

namespace App\Shared\Inicio;

use App\Shared\Auth\Actor;

/**
 * "Los números que le importan a esa persona" (C.0). Lo implementa el módulo que tiene el dato y lo registra en su
 * provider: `$this->app->tag([NumerosDePredio::class], NumerosDeInicio::TAG)`. Devuelve solo los que esa persona
 * puede ver según sus permisos; si no hay ninguno, una lista vacía.
 */
interface NumerosDeInicio
{
    public const string TAG = 'inicio.numeros';

    /** @return list<NumeroDeInicio> */
    public function para(Actor $actor): array;
}
