<?php

declare(strict_types=1);

namespace App\Shared\Etiquetas;

final class CatalogoEtiquetas
{
    /** @var array<string, class-string<EstadoConEtiqueta>> */
    private array $estados = [];

    /**
     * @param  class-string<EstadoConEtiqueta>  $enum
     */
    public function registrar(string $enum): void
    {
        $this->estados[$enum::maquina()] = $enum;
    }

    /** @return array<string, class-string<EstadoConEtiqueta>> */
    public function todos(): array
    {
        ksort($this->estados);

        return $this->estados;
    }
}
