<?php

declare(strict_types=1);

namespace App\Modules\Identidad\Application\Data;

/** Lo que quedó tildado en una columna de la grilla al guardar. */
final readonly class CambioDeRolData
{
    /**
     * @param  list<string>  $permisos  claves tildadas (el estado completo de la columna, no un diff)
     */
    public function __construct(
        public string $rolUuid,
        public array $permisos,
    ) {}
}
