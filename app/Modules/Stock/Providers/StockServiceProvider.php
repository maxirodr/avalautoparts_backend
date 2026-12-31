<?php

declare(strict_types=1);

namespace App\Modules\Stock\Providers;

use App\Modules\Casos\Events\CasoRegistrado;
use App\Modules\Casos\Events\DatosDelVehiculoCambiados;
use App\Modules\Casos\Events\DocumentoDelMotorCargado;
use App\Modules\Casos\Events\FotosDelCasoCambiadas;
use App\Modules\Identidad\Contracts\ManejadorDeAutorizacion;
use App\Modules\Ordenes\Contracts\PiezasParaDesarmar;
use App\Modules\Ordenes\Events\OrdenDesarmeCompletada;
use App\Modules\Predio\Events\VehiculoIdentificado;
use App\Modules\Predio\Events\VehiculoRecibido;
use App\Modules\Predio\Events\VehiculoUbicado;
use App\Modules\Stock\Contracts\DesarmeDePiezas;
use App\Modules\Stock\Contracts\RegistroPiezasMigradas;
use App\Modules\Stock\Contracts\VentasDelSistemaViejo;
use App\Modules\Stock\Domain\Enums\ConfirmacionPieza;
use App\Modules\Stock\Domain\Enums\EstadoConservacion;
use App\Modules\Stock\Domain\Enums\HabilitacionPieza;
use App\Modules\Stock\Domain\Enums\SituacionPieza;
use App\Modules\Stock\Events\EstadoComercialDePiezaCambiado;
use App\Modules\Stock\Events\FotoDePiezaAgregada;
use App\Modules\Stock\Events\PiezaConfirmada;
use App\Modules\Stock\Events\PiezaMovida;
use App\Modules\Stock\Events\PiezaStockeada;
use App\Modules\Stock\Infrastructure\Archivos\AutorizadorDeArchivosDeStock;
use App\Modules\Stock\Infrastructure\Autorizaciones\AjusteDeStockPorRechazo;
use App\Modules\Stock\Infrastructure\Console\ReconstruirMostradorCommand;
use App\Modules\Stock\Infrastructure\Console\VerificarMostradorCommand;
use App\Modules\Stock\Infrastructure\Contracts\DesarmeDePiezasPorEloquent;
use App\Modules\Stock\Infrastructure\Contracts\PiezasDelEntePorEloquent;
use App\Modules\Stock\Infrastructure\Contracts\PiezasMigradasPorEloquent;
use App\Modules\Stock\Infrastructure\Contracts\VentasDelSistemaViejoPorEloquent;
use App\Modules\Stock\Infrastructure\Listeners\ActualizarMostrador;
use App\Modules\Stock\Infrastructure\Listeners\CargarMotorDel04cam;
use App\Modules\Stock\Infrastructure\Listeners\CargarPiezasAlIdentificar;
use App\Modules\Stock\Infrastructure\Listeners\CargarPiezasAlRecibir;
use App\Modules\Stock\Infrastructure\Listeners\HabilitarPiezasAlFinalizar;
use App\Modules\Stock\Infrastructure\Listeners\MarcarPiezaSinOblea;
use App\Modules\Stock\Infrastructure\Listeners\SacarPiezaDelVehiculo;
use App\Modules\Stock\Infrastructure\Ordenes\PiezasParaDesarmarPorEloquent;
use App\Modules\Tramites\Contracts\PiezasDelEnte;
use App\Modules\Tramites\Events\ObleaAsignada;
use App\Modules\Tramites\Events\ObleaPerdida;
use App\Modules\Tramites\Events\TramiteCambioDePaso;
use App\Modules\Tramites\Events\TramiteFinalizado;
use App\Shared\Archivos\AutorizadoresDeArchivos;
use App\Shared\Calendario\CalendarioHabil;
use App\Shared\Modules\ModuleServiceProvider;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\Facades\Event;

final class StockServiceProvider extends ModuleServiceProvider
{
    public function register(): void
    {
        parent::register();

        $this->app->bind(PiezasDelEnte::class, PiezasDelEntePorEloquent::class);
        $this->app->bind(RegistroPiezasMigradas::class, PiezasMigradasPorEloquent::class);
        $this->app->bind(VentasDelSistemaViejo::class, VentasDelSistemaViejoPorEloquent::class);
        // Lo que Ordenes lee del stock y el ajuste que nace de un rechazo (§6.5).
        $this->app->bind(PiezasParaDesarmar::class, PiezasParaDesarmarPorEloquent::class);
        $this->app->tag([AjusteDeStockPorRechazo::class], ManejadorDeAutorizacion::TAG);
        $this->app->bind(DesarmeDePiezas::class, DesarmeDePiezasPorEloquent::class);
    }

    public function boot(): void
    {
        parent::boot();

        $this->app->make(AutorizadoresDeArchivos::class)->registrar('stock', AutorizadorDeArchivosDeStock::class);

        Event::listen(VehiculoRecibido::class, CargarPiezasAlRecibir::class);
        Event::listen(VehiculoIdentificado::class, CargarPiezasAlIdentificar::class);

        Event::listen([CasoRegistrado::class, DocumentoDelMotorCargado::class], CargarMotorDel04cam::class);
        Event::listen(ObleaPerdida::class, MarcarPiezaSinOblea::class);
        Event::listen(TramiteFinalizado::class, HabilitarPiezasAlFinalizar::class);
        Event::listen(OrdenDesarmeCompletada::class, SacarPiezaDelVehiculo::class);

        foreach ([PiezaStockeada::class, PiezaMovida::class, PiezaConfirmada::class, EstadoComercialDePiezaCambiado::class, FotoDePiezaAgregada::class, VehiculoUbicado::class, ObleaAsignada::class, FotosDelCasoCambiadas::class, DatosDelVehiculoCambiados::class, TramiteCambioDePaso::class] as $evento) {
            Event::listen($evento, ActualizarMostrador::class);
        }

        if ($this->app->runningInConsole()) {
            $this->commands([ReconstruirMostradorCommand::class, VerificarMostradorCommand::class]);
            $this->callAfterResolving(Schedule::class, static function (Schedule $schedule): void {
                $schedule->command(VerificarMostradorCommand::class)
                    ->dailyAt('03:30')->timezone(CalendarioHabil::ZONA_HORARIA)->withoutOverlapping()->onOneServer();
            });
        }
    }

    protected function estados(): array
    {
        return [ConfirmacionPieza::class, HabilitacionPieza::class, SituacionPieza::class, EstadoConservacion::class];
    }
}
