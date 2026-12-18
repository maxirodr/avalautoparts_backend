<?php

declare(strict_types=1);

namespace App\Modules\Casos\Contracts;

/**
 * Los tramitadores de una compañía con su correo (§6.1). Lo usa Avisos para configurar y mandar
 * los avisos al tramitador (E1-AVI-03).
 *
 * TODO(Línea B — Casos): implementar en Casos\Infrastructure y bindear en CasosServiceProvider
 * cuando existan `companias` / `tramitadores` (modelo-datos §4.4).
 */
interface DirectorioTramitadores
{
    /**
     * Todos, activos e inactivos. Lista vacía si la compañía no existe.
     *
     * @return list<TramitadorDeCompania>
     */
    public function tramitadoresDe(int $companiaId): array;
}
