<?php

declare(strict_types=1);

namespace App\Modules\Tramites\Infrastructure\Console;

use App\Modules\Tramites\Application\Actions\ApplyVigenciasDelCatalogoAction;
use Illuminate\Console\Command;

final class AplicarCatalogoCommand extends Command
{
    protected $signature = 'tramites:aplicar-catalogo';

    protected $description = 'Activa y desactiva las piezas del catálogo con cambio programado para hoy';

    public function handle(ApplyVigenciasDelCatalogoAction $accion): int
    {
        $this->info('Piezas que cambiaron: '.$accion->execute().'.');

        return self::SUCCESS;
    }
}
