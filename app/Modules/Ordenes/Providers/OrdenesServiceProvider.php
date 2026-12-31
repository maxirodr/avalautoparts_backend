<?php

declare(strict_types=1);

namespace App\Modules\Ordenes\Providers;

use App\Modules\Identidad\Contracts\ManejadorDeAutorizacion;
use App\Modules\Ordenes\Contracts\VehiculosMasDesarmados;
use App\Modules\Ordenes\Domain\Enums\EstadoAjusteDeStock;
use App\Modules\Ordenes\Domain\Enums\EstadoConsulta;
use App\Modules\Ordenes\Domain\Enums\EstadoEnvioADesarme;
use App\Modules\Ordenes\Domain\Enums\EstadoOrden;
use App\Modules\Ordenes\Domain\Enums\EstadoPedidoMovimiento;
use App\Modules\Ordenes\Domain\Enums\MotivoRechazo;
use App\Modules\Ordenes\Events\ConsultaBuscadorRespondida;
use App\Modules\Ordenes\Events\OrdenDemorada;
use App\Modules\Ordenes\Events\OrdenDesarmeCompletada;
use App\Modules\Ordenes\Events\OrdenDesarmePedida;
use App\Modules\Ordenes\Events\OrdenReasignada;
use App\Modules\Ordenes\Events\OrdenRechazada;
use App\Modules\Ordenes\Events\PedidoMovimientoGenerado;
use App\Modules\Ordenes\Infrastructure\Archivos\AutorizadorDeArchivosDeOrdenes;
use App\Modules\Ordenes\Infrastructure\Autorizaciones\AjusteDeStockDelRechazo;
use App\Modules\Ordenes\Infrastructure\Autorizaciones\DesarmeConTramiteSinFinalizar;
use App\Modules\Ordenes\Infrastructure\Autorizaciones\PrioridadSobreElLimite;
use App\Modules\Ordenes\Infrastructure\Console\AvisarDemorasCommand;
use App\Modules\Ordenes\Infrastructure\Contracts\OrdenesDeLosVehiculosPorEloquent;
use App\Modules\Ordenes\Infrastructure\Contracts\VehiculosMasDesarmadosPorStock;
use App\Modules\Ordenes\Infrastructure\Listeners\AvisarDeLasOrdenes;
use App\Modules\Ordenes\Infrastructure\Listeners\AvisarLlegadaALaSucursal;
use App\Modules\Ordenes\Infrastructure\Listeners\AvisarPedidoDeMovimiento;
use App\Modules\Ordenes\Infrastructure\Listeners\CerrarOrdenesDelCompactado;
use App\Modules\Ordenes\Infrastructure\Listeners\CumplirEnvioAlLlegar;
use App\Modules\Ordenes\Infrastructure\Listeners\SeguirAlVehiculo;
use App\Modules\Ordenes\Infrastructure\Listeners\SoltarEnvioDelQueSeCompacta;
use App\Modules\Predio\Events\VehiculoUbicado;
use App\Modules\Stock\Contracts\OrdenesDeLosVehiculos;
use App\Modules\Stock\Events\PiezaMovida;
use App\Modules\Stock\Events\PiezaRecibidaEnDestino;
use App\Modules\Stock\Events\VehiculoMarcadoParaCompactar;
use App\Modules\Stock\Events\VehiculoRetiradoParaCompactar;
use App\Shared\Archivos\AutorizadoresDeArchivos;
use App\Shared\Modules\ModuleServiceProvider;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\Facades\Event;

final class OrdenesServiceProvider extends ModuleServiceProvider
{
    public function register(): void
    {
        parent::register();

        $this->app->bind(VehiculosMasDesarmados::class, VehiculosMasDesarmadosPorStock::class);
        $this->app->bind(OrdenesDeLosVehiculos::class, OrdenesDeLosVehiculosPorEloquent::class);

        $this->app->tag([AjusteDeStockDelRechazo::class, DesarmeConTramiteSinFinalizar::class, PrioridadSobreElLimite::class], ManejadorDeAutorizacion::TAG);
    }

    public function boot(): void
    {
        parent::boot();

        $this->app->make(AutorizadoresDeArchivos::class)->registrar('ordenes', AutorizadorDeArchivosDeOrdenes::class);

        Event::listen(VehiculoUbicado::class, SeguirAlVehiculo::class);
        Event::listen(PiezaMovida::class, [SeguirAlVehiculo::class, 'alMoverseLaPieza']);
        Event::listen(VehiculoRetiradoParaCompactar::class, CerrarOrdenesDelCompactado::class);
        Event::listen(VehiculoUbicado::class, CumplirEnvioAlLlegar::class);
        Event::listen(VehiculoMarcadoParaCompactar::class, SoltarEnvioDelQueSeCompacta::class);
        Event::listen(ConsultaBuscadorRespondida::class, [AvisarDeLasOrdenes::class, 'alResponderse']);
        Event::listen(OrdenDesarmePedida::class, [AvisarDeLasOrdenes::class, 'alPedirse']);
        Event::listen(OrdenDesarmeCompletada::class, [AvisarDeLasOrdenes::class, 'alCompletarse']);
        Event::listen(OrdenRechazada::class, [AvisarDeLasOrdenes::class, 'alRechazarse']);
        Event::listen(OrdenReasignada::class, [AvisarDeLasOrdenes::class, 'alReasignarse']);
        Event::listen(OrdenDemorada::class, [AvisarDeLasOrdenes::class, 'alDemorarse']);
        Event::listen(PiezaRecibidaEnDestino::class, AvisarLlegadaALaSucursal::class);
        Event::listen(PedidoMovimientoGenerado::class, AvisarPedidoDeMovimiento::class);

        $this->commands([AvisarDemorasCommand::class]);
        $this->callAfterResolving(Schedule::class, static function (Schedule $schedule): void {
            $schedule->command(AvisarDemorasCommand::class)->everyTenMinutes()->withoutOverlapping();
        });
    }

    protected function estados(): array
    {
        return [EstadoOrden::class, EstadoConsulta::class, EstadoPedidoMovimiento::class, MotivoRechazo::class, EstadoAjusteDeStock::class, EstadoEnvioADesarme::class];
    }
}
