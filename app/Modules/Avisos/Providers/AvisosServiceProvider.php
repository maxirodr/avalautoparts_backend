<?php

declare(strict_types=1);

namespace App\Modules\Avisos\Providers;

use App\Modules\Avisos\Contracts\Avisador;
use App\Modules\Avisos\Contracts\AvisadorDeTramitadores;
use App\Modules\Avisos\Contracts\DestinatariosDeAvisos;
use App\Modules\Avisos\Contracts\EnviosRegistrados;
use App\Modules\Avisos\Contracts\QuienEligeDestinatarios;
use App\Modules\Avisos\Contracts\RegistroMensajesPreseteados;
use App\Modules\Avisos\Contracts\TextosDeCorreo;
use App\Modules\Avisos\Domain\Ports\CorreoDeAvisos;
use App\Modules\Avisos\Http\Middleware\EligeDestinatarios;
use App\Modules\Avisos\Infrastructure\AvisadorDeTramitadoresPorCorreo;
use App\Modules\Avisos\Infrastructure\AvisadorPorBandeja;
use App\Modules\Avisos\Infrastructure\DestinatariosPorSuscripcion;
use App\Modules\Avisos\Infrastructure\EnviosRegistradosEnBase;
use App\Modules\Avisos\Infrastructure\Mail\CorreoDeAvisosPorCola;
use App\Modules\Avisos\Infrastructure\RegistroMensajesPreseteadosEnPlantillas;
use App\Modules\Avisos\Infrastructure\TextosDeCorreoEnPlantillas;
use App\Shared\Modules\ModuleServiceProvider;
use Illuminate\Routing\Router;

final class AvisosServiceProvider extends ModuleServiceProvider
{
    public function register(): void
    {
        parent::register();

        $this->app->singleton(QuienEligeDestinatarios::class);
        $this->app->bind(Avisador::class, AvisadorPorBandeja::class);
        $this->app->bind(DestinatariosDeAvisos::class, DestinatariosPorSuscripcion::class);
        $this->app->bind(AvisadorDeTramitadores::class, AvisadorDeTramitadoresPorCorreo::class);
        $this->app->bind(EnviosRegistrados::class, EnviosRegistradosEnBase::class);
        $this->app->bind(CorreoDeAvisos::class, CorreoDeAvisosPorCola::class);
        $this->app->bind(TextosDeCorreo::class, TextosDeCorreoEnPlantillas::class);
        $this->app->bind(RegistroMensajesPreseteados::class, RegistroMensajesPreseteadosEnPlantillas::class);
    }

    public function boot(): void
    {
        $this->app->make(Router::class)->aliasMiddleware(EligeDestinatarios::ALIAS, EligeDestinatarios::class);

        parent::boot();
    }
}
