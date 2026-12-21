<?php

declare(strict_types=1);

namespace App\Modules\Tramites\Infrastructure\Console;

use App\Modules\Tramites\Application\Actions\AvisarVencimientosAction;
use Illuminate\Console\Command;

final class AvisarVencimientosCommand extends Command
{
    protected $signature = 'tramites:avisar-vencimientos';

    protected $description = 'Avisa los trámites que se acercan a los 365 días';

    public function handle(AvisarVencimientosAction $accion): int
    {
        $this->info('Trámites por vencer: '.$accion->execute().'.');

        return self::SUCCESS;
    }
}
