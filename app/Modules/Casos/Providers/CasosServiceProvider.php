<?php

declare(strict_types=1);

namespace App\Modules\Casos\Providers;

use App\Modules\Avisos\Contracts\QuienEligeDestinatarios;
use App\Modules\Casos\Application\Actions\ReclamarFacturasAction;
use App\Modules\Casos\Application\Services\ColumnasDeOtrosModulos;
use App\Modules\Casos\Application\Services\PapelesDelCaso;
use App\Modules\Casos\Contracts\BajaRegistral;
use App\Modules\Casos\Contracts\CasoBloqueos;
use App\Modules\Casos\Contracts\CasoLookup;
use App\Modules\Casos\Contracts\CasosPermiso;
use App\Modules\Casos\Contracts\CircuitoDel08;
use App\Modules\Casos\Contracts\CompletarFicha;
use App\Modules\Casos\Contracts\DatosDeVehiculos;
use App\Modules\Casos\Contracts\DirectorioTramitadores;
use App\Modules\Casos\Contracts\DocumentoDelMotor;
use App\Modules\Casos\Contracts\FotosDelCaso;
use App\Modules\Casos\Contracts\ModelosDeVehiculos;
use App\Modules\Casos\Contracts\NumeracionDelRp;
use App\Modules\Casos\Contracts\NumerosDeFabrica;
use App\Modules\Casos\Contracts\PapelesDelTramite;
use App\Modules\Casos\Contracts\PiezasPedidasDelCaso;
use App\Modules\Casos\Contracts\RegistrarCasoPorIdentificar;
use App\Modules\Casos\Contracts\RegistroCasosMigrados;
use App\Modules\Casos\Contracts\RegistroCompanias;
use App\Modules\Casos\Contracts\RegistroMarcasModelos;
use App\Modules\Casos\Contracts\RegistroTransportes;
use App\Modules\Casos\Contracts\ViajeDelVehiculo;
use App\Modules\Casos\Domain\Enums\CasoEstado;
use App\Modules\Casos\Domain\Enums\EstadoPago;
use App\Modules\Casos\Domain\Enums\EstadoTraslado;
use App\Modules\Casos\Domain\Enums\TipoHito;
use App\Modules\Casos\Domain\Ports\FuenteDeCotizacion;
use App\Modules\Casos\Events\HitoRegistrado;
use App\Modules\Casos\Events\OrdenDePagoConfirmada;
use App\Modules\Casos\Infrastructure\Archivos\AutorizadorDeArchivosDeCasos;
use App\Modules\Casos\Infrastructure\Autorizaciones\AnulacionDeCaso;
use App\Modules\Casos\Infrastructure\Console\CotizarPendientesCommand;
use App\Modules\Casos\Infrastructure\Console\PurgarFotosOriginalesCommand;
use App\Modules\Casos\Infrastructure\Console\ReclamarFacturasCommand;
use App\Modules\Casos\Infrastructure\Contracts\BajaRegistralPorFormularios;
use App\Modules\Casos\Infrastructure\Contracts\CasosPorEloquent;
use App\Modules\Casos\Infrastructure\Contracts\CircuitoDel08EnCasos;
use App\Modules\Casos\Infrastructure\Contracts\CompletarFichaPorEloquent;
use App\Modules\Casos\Infrastructure\Contracts\DatosDeVehiculosPorEloquent;
use App\Modules\Casos\Infrastructure\Contracts\DocumentoDelMotorEnBase;
use App\Modules\Casos\Infrastructure\Contracts\FotosDeRecepcion;
use App\Modules\Casos\Infrastructure\Contracts\ModelosDeVehiculosPorEloquent;
use App\Modules\Casos\Infrastructure\Contracts\NumeracionDelRpPorSecuencia;
use App\Modules\Casos\Infrastructure\Contracts\NumerosDeFabricaPorEloquent;
use App\Modules\Casos\Infrastructure\Contracts\PapelesDelTramitePorEloquent;
use App\Modules\Casos\Infrastructure\Contracts\RegistroDeCasoPorIdentificar;
use App\Modules\Casos\Infrastructure\Contracts\RegistroDeCasosMigrados;
use App\Modules\Casos\Infrastructure\Contracts\RegistroDeMaestros;
use App\Modules\Casos\Infrastructure\Contracts\ViajeDelVehiculoPorHitos;
use App\Modules\Casos\Infrastructure\Cotizacion\BancoNacionPorArgentinaDatos;
use App\Modules\Casos\Infrastructure\Listeners\AvisarMovimientoAlTramitador;
use App\Modules\Casos\Infrastructure\Listeners\AvisarOrdenDePago;
use App\Modules\Casos\Infrastructure\Listeners\PasarAlHistoricoAlFinalizarElTramite;
use App\Modules\Casos\Infrastructure\Listeners\RegistrarLlegadaAlPredio;
use App\Modules\Casos\Infrastructure\Listeners\RegistrarMovimientoDelTramite;
use App\Modules\Identidad\Contracts\ManejadorDeAutorizacion;
use App\Modules\Predio\Events\VehiculoRecibido;
use App\Modules\Tramites\Events\TramiteEnviado;
use App\Modules\Tramites\Events\TramiteFinalizado;
use App\Shared\Archivos\AutorizadoresDeArchivos;
use App\Shared\Calendario\CalendarioHabil;
use App\Shared\Modules\ModuleServiceProvider;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\Facades\Event;

final class CasosServiceProvider extends ModuleServiceProvider
{
    public function register(): void
    {
        parent::register();

        foreach ([CasoLookup::class, CasoBloqueos::class, PiezasPedidasDelCaso::class] as $lectura) {
            $this->app->bind($lectura, CasosPorEloquent::class);
        }

        foreach ([RegistroCompanias::class, RegistroMarcasModelos::class, RegistroTransportes::class, DirectorioTramitadores::class] as $maestros) {
            $this->app->bind($maestros, RegistroDeMaestros::class);
        }

        $this->app->bind(DatosDeVehiculos::class, DatosDeVehiculosPorEloquent::class);
        $this->app->bind(BajaRegistral::class, BajaRegistralPorFormularios::class);
        $this->app->bind(ModelosDeVehiculos::class, ModelosDeVehiculosPorEloquent::class);
        $this->app->bind(RegistrarCasoPorIdentificar::class, RegistroDeCasoPorIdentificar::class);
        $this->app->bind(CircuitoDel08::class, CircuitoDel08EnCasos::class);
        $this->app->bind(DocumentoDelMotor::class, DocumentoDelMotorEnBase::class);
        $this->app->bind(NumerosDeFabrica::class, NumerosDeFabricaPorEloquent::class);
        $this->app->bind(CompletarFicha::class, CompletarFichaPorEloquent::class);
        $this->app->bind(PapelesDelTramite::class, PapelesDelTramitePorEloquent::class);
        $this->app->bind(ViajeDelVehiculo::class, ViajeDelVehiculoPorHitos::class);
        $this->app->bind(FotosDelCaso::class, FotosDeRecepcion::class);
        $this->app->bind(RegistroCasosMigrados::class, RegistroDeCasosMigrados::class);
        $this->app->bind(NumeracionDelRp::class, NumeracionDelRpPorSecuencia::class);
        $this->app->bind(FuenteDeCotizacion::class, BancoNacionPorArgentinaDatos::class);
        $this->app->tag([AnulacionDeCaso::class], ManejadorDeAutorizacion::TAG);
        // Una lectura de la lista de documentos por request, no una por caso de la bandeja.
        $this->app->scoped(PapelesDelCaso::class);
        $this->app->scoped(ColumnasDeOtrosModulos::class);
    }

    public function boot(): void
    {
        parent::boot();

        $this->app->make(AutorizadoresDeArchivos::class)->registrar('casos', AutorizadorDeArchivosDeCasos::class);
        // A quién se avisa que falta una factura de compra lo elige Administración (H-ADM-25).
        $this->app->make(QuienEligeDestinatarios::class)->declarar(ReclamarFacturasAction::TIPO, CasosPermiso::Pagos);
        Event::listen(HitoRegistrado::class, AvisarMovimientoAlTramitador::class);
        Event::listen(VehiculoRecibido::class, RegistrarLlegadaAlPredio::class);
        Event::listen(OrdenDePagoConfirmada::class, AvisarOrdenDePago::class);
        Event::listen([TramiteEnviado::class, TramiteFinalizado::class], RegistrarMovimientoDelTramite::class);
        Event::listen(TramiteFinalizado::class, PasarAlHistoricoAlFinalizarElTramite::class);
        $this->commands([PurgarFotosOriginalesCommand::class, CotizarPendientesCommand::class, ReclamarFacturasCommand::class]);
        $this->callAfterResolving(Schedule::class, static function (Schedule $schedule): void {
            $schedule->command(PurgarFotosOriginalesCommand::class)->dailyAt('06:30')->withoutOverlapping();
            $schedule->command(CotizarPendientesCommand::class)->hourly()->withoutOverlapping();
            $schedule->command(ReclamarFacturasCommand::class)->weekdays()->dailyAt('09:00')->timezone(CalendarioHabil::ZONA_HORARIA)->withoutOverlapping();
        });
    }

    protected function estados(): array
    {
        return [CasoEstado::class, EstadoPago::class, EstadoTraslado::class, TipoHito::class];
    }
}
