<?php

declare(strict_types=1);

namespace App\Modules\Tramites\Infrastructure\Console;

use App\Modules\Tramites\Application\Actions\DetectarReiterativosAction;
use Illuminate\Console\Command;

final class DetectarReiterativosCommand extends Command
{
    protected $signature = 'tramites:detectar-reiterativos';

    protected $description = 'Propone reenviar la planilla de los trámites que no avanzan';

    public function handle(DetectarReiterativosAction $accion): int
    {
        $this->info('Reenvíos propuestos: '.$accion->execute().'.');

        return self::SUCCESS;
    }
}
