<?php

declare(strict_types=1);

namespace App\Modules\Tramites\Providers;

use App\Modules\Casos\Contracts\TramiteDeLasPiezas;
use App\Modules\Casos\Contracts\TramitesDeLaBandeja;
use App\Modules\Casos\Events\CasoEstadoCambiado;
use App\Modules\Casos\Events\CasoRegistrado;
use App\Modules\Casos\Events\CasoVolvioALaBaja;
use App\Modules\Casos\Events\TramoIniciado;
use App\Modules\Predio\Events\VehiculoIdentificado;
use App\Modules\Predio\Events\VehiculoRecibido;
use App\Modules\Tramites\Application\Services\PapelesDeObleas;
use App\Modules\Tramites\Contracts\CatalogoPiezas;
use App\Modules\Tramites\Contracts\ObleasDePiezas;
use App\Modules\Tramites\Contracts\PegadoDeObleas;
use App\Modules\Tramites\Contracts\PiezaDelCatalogoPorNombre;
use App\Modules\Tramites\Contracts\RegistroObleasMigradas;
use App\Modules\Tramites\Contracts\RegistroTramitesMigrados;
use App\Modules\Tramites\Contracts\TramiteDeCaso;
use App\Modules\Tramites\Domain\Enums\SemaforoTramite;
use App\Modules\Tramites\Domain\Enums\TramiteEstado;
use App\Modules\Tramites\Domain\Planillas\Listado\LectorDeListado;
use App\Modules\Tramites\Domain\Planillas\Parsers\ParserPlanilla04d;
use App\Modules\Tramites\Domain\Planillas\Parsers\ParserPlanillaIpv;
use App\Modules\Tramites\Domain\Planillas\Pdf\LectorPdf;
use App\Modules\Tramites\Domain\Planillas\SelectorParserPlanilla;
use App\Modules\Tramites\Domain\Ports\CorreoAlRegistro;
use App\Modules\Tramites\Events\StockDeObleasBajo;
use App\Modules\Tramites\Events\TramiteFinalizado;
use App\Modules\Tramites\Events\TramitePorVencer;
use App\Modules\Tramites\Events\TramiteRechazado;
use App\Modules\Tramites\Events\TramiteSinAvanzar;
use App\Modules\Tramites\Events\TramiteUrgentePedido;
use App\Modules\Tramites\Infrastructure\Archivos\AutorizadorDeArchivosDeTramites;
use App\Modules\Tramites\Infrastructure\Catalogo\EloquentCatalogoPiezas;
use App\Modules\Tramites\Infrastructure\Catalogo\PiezaDelCatalogoPorNombreEnIndice;
use App\Modules\Tramites\Infrastructure\Console\AplicarCatalogoCommand;
use App\Modules\Tramites\Infrastructure\Console\AvisarVencimientosCommand;
use App\Modules\Tramites\Infrastructure\Console\ControlarObleasCommand;
use App\Modules\Tramites\Infrastructure\Console\DetectarReiterativosCommand;
use App\Modules\Tramites\Infrastructure\Contracts\ObleasDePiezasPorEloquent;
use App\Modules\Tramites\Infrastructure\Contracts\PegadoDeObleasPorEloquent;
use App\Modules\Tramites\Infrastructure\Contracts\RegistroObleasMigradasPorEloquent;
use App\Modules\Tramites\Infrastructure\Contracts\RegistroTramitesMigradosPorEloquent;
use App\Modules\Tramites\Infrastructure\Contracts\SemaforosDeLaBandeja;
use App\Modules\Tramites\Infrastructure\Contracts\TramiteDeCasoPorEloquent;
use App\Modules\Tramites\Infrastructure\Contracts\TramiteDeLasPiezasPorEloquent;
use App\Modules\Tramites\Infrastructure\Excel\OpenSpoutLectorDeListado;
use App\Modules\Tramites\Infrastructure\Listeners\AbrirTramiteDelCaso;
use App\Modules\Tramites\Infrastructure\Listeners\AnotarBajaPorDefinir;
use App\Modules\Tramites\Infrastructure\Listeners\AvisarBajaPorDefinir;
use App\Modules\Tramites\Infrastructure\Listeners\AvisarDelTramite;
use App\Modules\Tramites\Infrastructure\Listeners\AvisarStockDeObleas;
use App\Modules\Tramites\Infrastructure\Listeners\ResponderPedidosUrgentes;
use App\Modules\Tramites\Infrastructure\Listeners\SeguirAlVehiculo;
use App\Modules\Tramites\Infrastructure\Mail\CorreoAlRegistroPorCola;
use App\Modules\Tramites\Infrastructure\NumerosDeTramites;
use App\Modules\Tramites\Infrastructure\Pdf\PopplerLectorPdf;
use App\Shared\Archivos\AutorizadoresDeArchivos;
use App\Shared\Calendario\CalendarioHabil;
use App\Shared\Inicio\NumerosDeInicio;
use App\Shared\Modules\ModuleServiceProvider;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\Facades\Event;

final class TramitesServiceProvider extends ModuleServiceProvider
{
    /** Parsers de la planilla del ente (ADR-009 §2): un formato nuevo del ente = un parser más acá. */
    public const string TAG_PARSERS_PLANILLA = 'tramites.parsers_planilla';

    public function register(): void
    {
        parent::register();

        $this->app->bind(CatalogoPiezas::class, EloquentCatalogoPiezas::class);
        $this->app->bind(TramitesDeLaBandeja::class, SemaforosDeLaBandeja::class);
        $this->app->bind(TramiteDeCaso::class, TramiteDeCasoPorEloquent::class);
        $this->app->bind(TramiteDeLasPiezas::class, TramiteDeLasPiezasPorEloquent::class);
        $this->app->bind(ObleasDePiezas::class, ObleasDePiezasPorEloquent::class);
        $this->app->bind(PegadoDeObleas::class, PegadoDeObleasPorEloquent::class);
        $this->app->bind(RegistroTramitesMigrados::class, RegistroTramitesMigradosPorEloquent::class);
        $this->app->bind(RegistroObleasMigradas::class, RegistroObleasMigradasPorEloquent::class);
        $this->app->bind(PiezaDelCatalogoPorNombre::class, PiezaDelCatalogoPorNombreEnIndice::class);
        $this->app->tag([NumerosDeTramites::class], NumerosDeInicio::TAG);

        $this->app->bind(CorreoAlRegistro::class, CorreoAlRegistroPorCola::class);
        $this->app->bind(LectorDeListado::class, OpenSpoutLectorDeListado::class);
        $this->app->bind(LectorPdf::class, static fn (): PopplerLectorPdf => new PopplerLectorPdf(
            directorioBinarios: (string) config('tramites.planilla_ente.poppler_bin_dir'),
            timeoutSegundos: (int) config('tramites.planilla_ente.timeout_segundos'),
            maximoBytes: (int) config('tramites.planilla_ente.maximo_bytes'),
            maximoPaginas: (int) config('tramites.planilla_ente.maximo_paginas'),
        ));

        $this->app->tag([ParserPlanilla04d::class, ParserPlanillaIpv::class], self::TAG_PARSERS_PLANILLA);

        $this->app->bind(SelectorParserPlanilla::class, fn (): SelectorParserPlanilla => new SelectorParserPlanilla(
            $this->app->tagged(self::TAG_PARSERS_PLANILLA),
        ));
    }

    public function boot(): void
    {
        parent::boot();

        Event::listen(CasoRegistrado::class, AbrirTramiteDelCaso::class);
        Event::listen(CasoVolvioALaBaja::class, AnotarBajaPorDefinir::class);
        Event::listen(CasoVolvioALaBaja::class, AvisarBajaPorDefinir::class);
        Event::listen([TramoIniciado::class, VehiculoRecibido::class, VehiculoIdentificado::class, CasoEstadoCambiado::class], SeguirAlVehiculo::class);
        Event::listen([TramiteSinAvanzar::class, TramitePorVencer::class, TramiteUrgentePedido::class], AvisarDelTramite::class);
        Event::listen([TramiteFinalizado::class, TramiteRechazado::class], ResponderPedidosUrgentes::class);

        Event::listen(StockDeObleasBajo::class, AvisarStockDeObleas::class);
        $this->app->make(AutorizadoresDeArchivos::class)->registrar(PapelesDeObleas::MODULO, AutorizadorDeArchivosDeTramites::class);

        $this->commands([AvisarVencimientosCommand::class, DetectarReiterativosCommand::class, ControlarObleasCommand::class, AplicarCatalogoCommand::class]);
        $this->callAfterResolving(Schedule::class, static function (Schedule $schedule): void {
            $schedule->command(DetectarReiterativosCommand::class)->weekdays()->dailyAt('08:00')->timezone(CalendarioHabil::ZONA_HORARIA)->withoutOverlapping()->onOneServer();
            $schedule->command(AplicarCatalogoCommand::class)->dailyAt('00:05')->timezone(CalendarioHabil::ZONA_HORARIA)->withoutOverlapping()->onOneServer();
            $schedule->command(ControlarObleasCommand::class)->dailyAt('08:20')->timezone(CalendarioHabil::ZONA_HORARIA)->withoutOverlapping()->onOneServer();
            $schedule->command(AvisarVencimientosCommand::class)->dailyAt('08:10')->timezone(CalendarioHabil::ZONA_HORARIA)->withoutOverlapping()->onOneServer();
        });
    }

    protected function estados(): array
    {
        return [TramiteEstado::class, SemaforoTramite::class];
    }
}
