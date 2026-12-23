<?php

declare(strict_types=1);

namespace App\Shared\Inicio;

use LogicException;

/** Todas las pantallas que los módulos suman al inicio, por orden. */
final class CatalogoDeInicio
{
    /** @var array<string, AccesoDeInicio> */
    private array $accesos = [];

    /** @var array<string, string> El módulo que declaró cada acceso, por clave. */
    private array $modulos = [];

    /** @param  class-string<InicioDelModulo>  $enum */
    public function registrarEnum(string $enum): void
    {
        foreach ($enum::cases() as $caso) {
            $this->registrar($caso->acceso(), $enum);
        }
    }

    /** `$modulo`: quién lo declara; sin él, el acceso cuenta como un módulo propio. */
    public function registrar(AccesoDeInicio $acceso, ?string $modulo = null): void
    {
        if (isset($this->accesos[$acceso->clave])) {
            throw new LogicException("El acceso del inicio [{$acceso->clave}] está declarado dos veces.");
        }

        $this->accesos[$acceso->clave] = $acceso;
        $this->modulos[$acceso->clave] = $modulo ?? $acceso->clave;
    }

    /** @return list<AccesoDeInicio> */
    public function todos(): array
    {
        $accesos = array_values($this->accesos);
        usort($accesos, fn (AccesoDeInicio $a, AccesoDeInicio $b): int => [$a->orden, $a->clave] <=> [$b->orden, $b->clave]);

        return $accesos;
    }

    public function moduloDe(AccesoDeInicio $acceso): string
    {
        return $this->modulos[$acceso->clave] ?? $acceso->clave;
    }
}
