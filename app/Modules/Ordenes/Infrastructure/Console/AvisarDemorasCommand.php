<?php

declare(strict_types=1);

namespace App\Modules\Ordenes\Infrastructure\Console;

use App\Modules\Ordenes\Application\Actions\AvisarDemorasAction;
use Illuminate\Console\Command;

final class AvisarDemorasCommand extends Command
{
    protected $signature = 'ordenes:avisar-demoras';

    protected $description = 'Avisa al vendedor de las órdenes de desarme que llevan demasiado tiempo esperando';

    public function handle(AvisarDemorasAction $avisar): int
    {
        $this->info('Órdenes demoradas avisadas: '.$avisar->execute().'.');

        return self::SUCCESS;
    }
}
