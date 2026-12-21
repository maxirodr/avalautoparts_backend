<?php

declare(strict_types=1);

namespace App\Modules\Stock\Infrastructure\Console;

use App\Modules\Stock\Application\Actions\ProyectarPiezaEnMostrador;
use Illuminate\Console\Command;

/**
 * Rehace desde la fuente todas las filas del mostrador (ADR-008 §2), por lotes y sin cortar la consulta: después de la
 * importación inicial. `mostrador:verificar` hace lo mismo cada noche y avisa si tuvo que corregir algo.
 */
final class ReconstruirMostradorCommand extends Command
{
    protected $signature = 'mostrador:reconstruir';

    protected $description = 'Rehace la consulta del mostrador desde las piezas, los vehículos y sus ubicaciones';

    public function handle(ProyectarPiezaEnMostrador $proyectar): int
    {
        $this->info("Filas actualizadas: {$proyectar->todas()}.");

        return self::SUCCESS;
    }
}
