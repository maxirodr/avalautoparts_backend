<?php

declare(strict_types=1);

namespace App\Modules\Casos\Infrastructure\Console;

use App\Modules\Casos\Application\Actions\RegistrarCostoAction;
use App\Modules\Casos\Domain\Models\Caso;
use Illuminate\Console\Command;

/** Los costos en dólares que quedaron con la "cotización pendiente" (§6.1) se completan solos. */
final class CotizarPendientesCommand extends Command
{
    protected $signature = 'casos:cotizar-pendientes';

    protected $description = 'Completa la cotización del dólar de los costos que la tienen pendiente';

    public function handle(RegistrarCostoAction $costos): int
    {
        $completados = 0;
        $pendientes = Caso::query()->whereNotNull('costo_usd')->whereNull('cotizacion_id')->whereNotNull('fecha_pago_unidad')->orderBy('id')->limit(200)->get();

        foreach ($pendientes as $caso) {
            // Si la fuente no la da para uno, el siguiente puede ser de otro día.
            $completados += $costos->cotizarPendiente($caso) ? 1 : 0;
        }

        $this->info("Cotizados: {$completados} de {$pendientes->count()}.");

        return self::SUCCESS;
    }
}
