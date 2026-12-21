<?php

declare(strict_types=1);

namespace App\Modules\Tramites\Infrastructure\Console;

use App\Modules\Tramites\Application\Actions\CheckReposicionObleasAction;
use Illuminate\Console\Command;

final class ControlarObleasCommand extends Command
{
    protected $signature = 'tramites:controlar-obleas';

    protected $description = 'Avisa si las obleas disponibles no alcanzan';

    public function handle(CheckReposicionObleasAction $accion): int
    {
        $this->info('Obleas que faltan para el nivel de reposición: '.$accion->execute().'.');

        return self::SUCCESS;
    }
}
