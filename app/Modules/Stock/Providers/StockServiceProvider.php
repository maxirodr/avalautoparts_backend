<?php

declare(strict_types=1);

namespace App\Modules\Stock\Providers;

use App\Modules\Casos\Contracts\VehiculosPartidos;
use App\Modules\Casos\Events\CasoRegistrado;
use App\Modules\Casos\Events\DatosDelVehiculoCambiados;
use App\Modules\Casos\Events\DocumentoDelMotorCargado;
use App\Modules\Casos\Events\FotosDelCasoCambiadas;
use App\Modules\Identidad\Contracts\ManejadorDeAutorizacion;
use App\Modules\Predio\Events\VehiculoIdentificado;
use App\Modules\Predio\Events\VehiculoRecibido;
use App\Modules\Predio\Events\VehiculoUbicado;
use App\Modules\Stock\Contracts\AjusteDeStockPorRechazo;
use App\Modules\Stock\Contracts\ConfirmacionDePiezas;
use App\Modules\Stock\Contracts\DesarmeDePiezas;
use App\Modules\Stock\Contracts\DesarmeDeVehiculos;
use App\Modules\Stock\Contracts\PiezasParaDesarmar;
use App\Modules\Stock\Contracts\RegistroPiezasMigradas;
use App\Modules\Stock\Contracts\RevisionDelBuscador;
use App\Modules\Stock\Contracts\SituacionDeVehiculos;
use App\Modules\Stock\Contracts\StockExistente;
use App\Modules\Stock\Contracts\VentasDelSistemaViejo;
use App\Modules\Stock\Domain\Enums\ConfirmacionPieza;
use App\Modules\Stock\Domain\Enums\EstadoCompactacion;
use App\Modules\Stock\Domain\Enums\EstadoConservacion;
use App\Modules\Stock\Domain\Enums\EstadoFaltante;
use App\Modules\Stock\Domain\Enums\EstadoRemito;
use App\Modules\Stock\Domain\Enums\HabilitacionPieza;
use App\Modules\Stock\Domain\Enums\SituacionPieza;
use App\Modules\Stock\Events\EstadoComercialDePiezaCambiado;
use App\Modules\Stock\Events\FotoDePiezaAgregada;
use App\Modules\Stock\Events\PiezaConfirmada;
use App\Modules\Stock\Events\PiezaMovida;
use App\Modules\Stock\Events\PiezaStockeada;
use App\Modules\Stock\Events\VehiculoMarcadoParaCompactar;
use App\Modules\Stock\Infrastructure\Archivos\AutorizadorDeArchivosDeStock;
use App\Modules\Stock\Infrastructure\Autorizaciones\CompactarConPendientes;
use App\Modules\Stock\Infrastructure\Console\ReconstruirMostradorCommand;
use App\Modules\Stock\Infrastructure\Console\VerificarMostradorCommand;
use App\Modules\Stock\Infrastructure\Contracts\AjusteDeStockPorRechazoPorEloquent;
use App\Modules\Stock\Infrastructure\Contracts\ConfirmacionDePiezasPorEloquent;
use App\Modules\Stock\Infrastructure\Contracts\DesarmeDePiezasPorEloquent;
use App\Modules\Stock\Infrastructure\Contracts\DesarmeDeVehiculosPorEloquent;
use App\Modules\Stock\Infrastructure\Contracts\PiezasDelEntePorEloquent;
use App\Modules\Stock\Infrastructure\Contracts\PiezasMigradasPorEloquent;
use App\Modules\Stock\Infrastructure\Contracts\PiezasParaDesarmarPorEloquent;
use App\Modules\Stock\Infrastructure\Contracts\RevisionDelBuscadorPorEloquent;
use App\Modules\Stock\Infrastructure\Contracts\SituacionDeVehiculosPorEloquent;
use App\Modules\Stock\Infrastructure\Contracts\StockExistentePorEloquent;
use App\Modules\Stock\Infrastructure\Contracts\VehiculosPartidosPorEloquent;
use App\Modules\Stock\Infrastructure\Contracts\VentasDelSistemaViejoPorEloquent;
use App\Modules\Stock\Infrastructure\Listeners\ActualizarMostrador;
use App\Modules\Stock\Infrastructure\Listeners\AvisarVehiculoParaCompactar;
use App\Modules\Stock\Infrastructure\Listeners\CargarMotorDel04cam;
use App\Modules\Stock\Infrastructure\Listeners\CargarPiezasAlIdentificar;
use App\Modules\Stock\Infrastructure\Listeners\CargarPiezasAlRecibir;
use App\Modules\Stock\Infrastructure\Listeners\HabilitarPiezasAlFinalizar;
use App\Modules\Stock\Infrastructure\Listeners\MarcarPiezaSinOblea;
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
        $this->app->bind(RevisionDelBuscador::class, RevisionDelBuscadorPorEloquent::class);
        $this->app->bind(DesarmeDePiezas::class, DesarmeDePiezasPorEloquent::class);
        // Lo que usa Órdenes (§6.5, línea F): leer las piezas, el ajuste por rechazo ya aprobado y confirmar al verla.
        $this->app->bind(PiezasParaDesarmar::class, PiezasParaDesarmarPorEloquent::class);
        $this->app->bind(AjusteDeStockPorRechazo::class, AjusteDeStockPorRechazoPorEloquent::class);
        $this->app->bind(ConfirmacionDePiezas::class, ConfirmacionDePiezasPorEloquent::class);
        $this->app->bind(StockExistente::class, StockExistentePorEloquent::class);
        $this->app->bind(DesarmeDeVehiculos::class, DesarmeDeVehiculosPorEloquent::class);
        // Lo que Casos pregunta sin depender de Stock (§6.4): si el vehículo ya está partido.
        $this->app->bind(VehiculosPartidos::class, VehiculosPartidosPorEloquent::class);
        $this->app->bind(SituacionDeVehiculos::class, SituacionDeVehiculosPorEloquent::class);
        $this->app->tag([CompactarConPendientes::class], ManejadorDeAutorizacion::TAG);
    }

    public function boot(): void
    {
        parent::boot();

        $this->app->make(AutorizadoresDeArchivos::class)->registrar('stock', AutorizadorDeArchivosDeStock::class);

        Event::listen(VehiculoRecibido::class, CargarPiezasAlRecibir::class);
        Event::listen(VehiculoIdentificado::class, CargarPiezasAlIdentificar::class);

        Event::listen([CasoRegistrado::class, DocumentoDelMotorCargado::class], CargarMotorDel04cam::class);
        Event::listen(ObleaPerdida::class, MarcarPiezaSinOblea::class);
        Event::listen(VehiculoMarcadoParaCompactar::class, AvisarVehiculoParaCompactar::class);
        Event::listen(TramiteFinalizado::class, HabilitarPiezasAlFinalizar::class);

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
        return [ConfirmacionPieza::class, HabilitacionPieza::class, SituacionPieza::class, EstadoConservacion::class, EstadoRemito::class, EstadoFaltante::class, EstadoCompactacion::class];
    }
}
