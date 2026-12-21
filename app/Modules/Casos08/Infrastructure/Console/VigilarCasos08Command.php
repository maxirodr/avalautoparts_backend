<?php

declare(strict_types=1);

namespace App\Modules\Casos08\Infrastructure\Console;

use App\Modules\Casos08\Application\Actions\VigilarCasos08Action;
use Illuminate\Console\Command;

final class VigilarCasos08Command extends Command
{
    protected $signature = 'casos08:vigilar';

    protected $description = 'Marca las esperas vencidas de los 08 y avisa las demoras, las exenciones y las cuotas por vencer';

    public function handle(VigilarCasos08Action $vigilar): int
    {
        $this->info('Situaciones para avisar: '.$vigilar->execute().'.');

        return self::SUCCESS;
    }
}
