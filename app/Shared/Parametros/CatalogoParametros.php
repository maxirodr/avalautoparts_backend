<?php

declare(strict_types=1);

namespace App\Shared\Parametros;

use LogicException;

final class CatalogoParametros
{
    /** @var array<string, ParametroDeclarado> */
    private array $parametros = [];

    /**
     * @param  class-string<ParametroDelModulo>  $enum
     */
    public function registrarEnum(string $enum): void
    {
        foreach ($enum::cases() as $caso) {
            $declarado = $caso->definicion();

            if (isset($this->parametros[$declarado->clave])) {
                throw new LogicException("El parámetro [{$declarado->clave}] está declarado dos veces.");
            }

            $this->parametros[$declarado->clave] = $declarado;
        }
    }

    /** @return array<string, ParametroDeclarado> */
    public function todos(): array
    {
        ksort($this->parametros);

        return $this->parametros;
    }

    public function get(string $clave): ?ParametroDeclarado
    {
        return $this->parametros[$clave] ?? null;
    }
}
