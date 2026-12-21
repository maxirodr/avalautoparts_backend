<?php

declare(strict_types=1);

namespace App\Shared\Inicio;

/** Un número del inicio, contado de verdad por el módulo dueño. `acceso`: la clave de la pantalla que lo muestra. */
final readonly class NumeroDeInicio
{
    public function __construct(
        public string $clave,
        public string $nombre,
        public int $valor,
        public ?string $acceso = null,
        public int $orden = 100,
    ) {}
}
