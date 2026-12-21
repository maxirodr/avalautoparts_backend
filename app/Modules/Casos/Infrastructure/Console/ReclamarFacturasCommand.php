<?php

declare(strict_types=1);

namespace App\Modules\Casos\Infrastructure\Console;

use App\Modules\Casos\Application\Actions\ReclamarFacturasAction;
use App\Modules\Casos\Contracts\CasosParametro;
use App\Shared\Parametros\Parametros;
use App\Shared\Parametros\ParametroSinValorException;
use Illuminate\Console\Command;

final class ReclamarFacturasCommand extends Command
{
    protected $signature = 'casos:reclamar-facturas';

    protected $description = 'Reclama a las compañías las facturas de los vehículos que no la tienen cargada';

    public function handle(ReclamarFacturasAction $reclamar, Parametros $parametros): int
    {
        try {
            $dias = $parametros->dias(CasosParametro::ReclamoFacturaDias);
        } catch (ParametroSinValorException) {
            $this->info('Falta definir cada cuántos días se reclama: no se reclamó nada.');

            return self::SUCCESS;
        }

        $this->info('Compañías reclamadas: '.$reclamar->execute(max(1, $dias)).'.');

        return self::SUCCESS;
    }
}
