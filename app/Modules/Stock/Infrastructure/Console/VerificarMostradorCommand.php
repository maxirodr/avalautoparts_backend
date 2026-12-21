<?php

declare(strict_types=1);

namespace App\Modules\Stock\Infrastructure\Console;

use App\Modules\Stock\Application\Actions\ProyectarPiezaEnMostrador;
use Illuminate\Console\Command;
use Psr\Log\LoggerInterface;

/** Red de seguridad nocturna (ADR-008 §2): si corrige algo, falta un evento que reproyecte ese cambio. */
final class VerificarMostradorCommand extends Command
{
    protected $signature = 'mostrador:verificar';

    protected $description = 'Compara la consulta del mostrador con la fuente y corrige lo que difiera';

    public function handle(ProyectarPiezaEnMostrador $proyectar, LoggerInterface $log): int
    {
        $corregidas = $proyectar->todas();
        if ($corregidas > 0) {
            $log->warning('mostrador:verificar corrigió filas desactualizadas', ['corregidas' => $corregidas]);
        }

        $this->info("Filas corregidas: {$corregidas}.");

        return self::SUCCESS;
    }
}
