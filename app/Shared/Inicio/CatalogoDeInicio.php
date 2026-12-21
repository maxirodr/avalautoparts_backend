<?php

declare(strict_types=1);

namespace App\Shared\Inicio;

use LogicException;

/** Todas las pantallas que los módulos suman al inicio, por orden. */
final class CatalogoDeInicio
{
    /** @var array<string, AccesoDeInicio> */
    private array $accesos = [];

    /** @param  class-string<InicioDelModulo>  $enum */
    public function registrarEnum(string $enum): void
    {
        foreach ($enum::cases() as $caso) {
            $this->registrar($caso->acceso());
        }
    }

    public function registrar(AccesoDeInicio $acceso): void
    {
        if (isset($this->accesos[$acceso->clave])) {
            throw new LogicException("El acceso del inicio [{$acceso->clave}] está declarado dos veces.");
        }

        $this->accesos[$acceso->clave] = $acceso;
    }

    /** @return list<AccesoDeInicio> */
    public function todos(): array
    {
        $accesos = array_values($this->accesos);
        usort($accesos, fn (AccesoDeInicio $a, AccesoDeInicio $b): int => [$a->orden, $a->clave] <=> [$b->orden, $b->clave]);

        return $accesos;
    }
}
