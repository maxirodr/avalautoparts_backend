<?php

declare(strict_types=1);

namespace Tests\Modules\Avisos\Support;

use App\Modules\Casos\Contracts\DirectorioTramitadores;
use App\Modules\Casos\Contracts\TramitadorDeCompania;

/** Doble de Casos mientras no existan `companias` / `tramitadores`. Datos ficticios. */
final class DirectorioTramitadoresFalso implements DirectorioTramitadores
{
    /** @param  array<int, list<TramitadorDeCompania>>  $porCompania */
    public function __construct(private array $porCompania) {}

    public function tramitadoresDe(int $companiaId): array
    {
        return $this->porCompania[$companiaId] ?? [];
    }

    /** Compañía 1: tres tramitadores. Compañía 2: dos (uno inactivo). */
    public static function instalar(): self
    {
        $falso = new self([
            1 => [
                new TramitadorDeCompania(11, 'Tramitadora Uno', 'uno@e2e.test', true),
                new TramitadorDeCompania(12, 'Tramitador Dos', 'dos@e2e.test', true),
                new TramitadorDeCompania(13, 'Tramitadora Tres', 'tres@e2e.test', true),
            ],
            2 => [
                new TramitadorDeCompania(21, 'Tramitador Cuatro', 'cuatro@e2e.test', true),
                new TramitadorDeCompania(22, 'Tramitadora Cinco', 'cinco@e2e.test', false),
            ],
        ]);
        app()->instance(DirectorioTramitadores::class, $falso);

        return $falso;
    }
}
