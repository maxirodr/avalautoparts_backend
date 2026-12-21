<?php

declare(strict_types=1);

namespace App\Shared\Inicio;

use BackedEnum;

/**
 * Una pantalla a la que se puede entrar desde el inicio (C.0). La ve quien tiene alguno de `$permisos`.
 * `$abre`: si la persona puede abrir directo ahí, con qué prioridad (la menor gana; null = nunca abre ahí).
 * `$orden`: lugar entre los accesos.
 */
final readonly class AccesoDeInicio
{
    /** @param  list<BackedEnum>  $permisos */
    public function __construct(
        public string $clave,
        public string $nombre,
        public array $permisos,
        public int $orden,
        public ?int $abre = null,
    ) {}
}
