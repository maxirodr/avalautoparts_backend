<?php

declare(strict_types=1);

namespace App\Modules\Casos\Infrastructure\Console;

use App\Modules\Casos\Application\Actions\PurgarFotosOriginalesAction;
use Illuminate\Console\Command;

final class PurgarFotosOriginalesCommand extends Command
{
    protected $signature = 'casos:purgar-fotos-originales';

    protected $description = 'Borra las fotos originales pasado su plazo; queda la versión 3×2';

    public function handle(PurgarFotosOriginalesAction $purgar): int
    {
        $this->info("Originales borradas: {$purgar->execute()}");

        return self::SUCCESS;
    }
}
