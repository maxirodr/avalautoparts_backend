<?php

declare(strict_types=1);

namespace App\Modules\Predio\Providers;

use App\Modules\Casos\Contracts\LugaresDeLaBandeja;
use App\Modules\Casos\Contracts\PredioParaLaLogistica;
use App\Modules\Casos\Events\CasoRegistrado;
use App\Modules\Casos\Events\TramoIniciado;
use App\Modules\Casos\Events\TramoTerminado;
use App\Modules\Predio\Contracts\CargaDeUbicaciones;
use App\Modules\Predio\Contracts\RetiroDeVehiculos;
use App\Modules\Predio\Contracts\UbicacionDeEstructuras;
use App\Modules\Predio\Contracts\UbicacionDeVehiculos;
use App\Modules\Predio\Contracts\Ubicaciones;
use App\Modules\Predio\Infrastructure\CargaDeUbicacionesEloquent;
use App\Modules\Predio\Infrastructure\Listeners\MarcarVehiculoIdentificado;
use App\Modules\Predio\Infrastructure\Listeners\SeguirElViaje;
use App\Modules\Predio\Infrastructure\LogisticaDelPredio;
use App\Modules\Predio\Infrastructure\LugaresParaLaBandeja;
use App\Modules\Predio\Infrastructure\RetiroDeVehiculosEloquent;
use App\Modules\Predio\Infrastructure\UbicacionDeEstructurasEloquent;
use App\Modules\Predio\Infrastructure\UbicacionDeVehiculosEloquent;
use App\Modules\Predio\Infrastructure\UbicacionesEloquent;
use App\Shared\Modules\ModuleServiceProvider;
use Illuminate\Support\Facades\Event;

final class PredioServiceProvider extends ModuleServiceProvider
{
    public function register(): void
    {
        parent::register();

        $this->app->bind(LugaresDeLaBandeja::class, LugaresParaLaBandeja::class);
        $this->app->bind(PredioParaLaLogistica::class, LogisticaDelPredio::class);
        $this->app->bind(Ubicaciones::class, UbicacionesEloquent::class);
        $this->app->bind(UbicacionDeVehiculos::class, UbicacionDeVehiculosEloquent::class);
        $this->app->bind(UbicacionDeEstructuras::class, UbicacionDeEstructurasEloquent::class);
        $this->app->bind(RetiroDeVehiculos::class, RetiroDeVehiculosEloquent::class);
        $this->app->bind(CargaDeUbicaciones::class, CargaDeUbicacionesEloquent::class);
    }

    public function boot(): void
    {
        parent::boot();

        Event::listen(CasoRegistrado::class, MarcarVehiculoIdentificado::class);
        Event::listen([TramoIniciado::class, TramoTerminado::class], SeguirElViaje::class);
    }
}
