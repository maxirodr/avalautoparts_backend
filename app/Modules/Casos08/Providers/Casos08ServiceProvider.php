<?php

declare(strict_types=1);

namespace App\Modules\Casos08\Providers;

use App\Modules\Casos\Events\CasoEstadoCambiado;
use App\Modules\Casos\Events\CasoRegistrado;
use App\Modules\Casos08\Infrastructure\Archivos\AutorizadorDeArchivosDelExpediente;
use App\Modules\Casos08\Infrastructure\Console\VigilarCasos08Command;
use App\Modules\Casos08\Infrastructure\Listeners\SeguirElCaso;
use App\Shared\Archivos\AutorizadoresDeArchivos;
use App\Shared\Calendario\CalendarioHabil;
use App\Shared\Modules\ModuleServiceProvider;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\Facades\Event;

final class Casos08ServiceProvider extends ModuleServiceProvider
{
    public function boot(): void
    {
        parent::boot();

        $this->app->make(AutorizadoresDeArchivos::class)->registrar('casos08', AutorizadorDeArchivosDelExpediente::class);
        Event::listen(CasoRegistrado::class, [SeguirElCaso::class, 'abrir']);
        Event::listen(CasoEstadoCambiado::class, [SeguirElCaso::class, 'cerrar']);
        $this->commands([VigilarCasos08Command::class]);
        $this->callAfterResolving(Schedule::class, static function (Schedule $schedule): void {
            $schedule->command(VigilarCasos08Command::class)->dailyAt('08:00')->timezone(CalendarioHabil::ZONA_HORARIA)->withoutOverlapping();
        });
    }
}
