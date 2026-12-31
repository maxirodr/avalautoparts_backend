<?php

declare(strict_types=1);

namespace App\Modules\Importacion\Providers;

use App\Modules\Importacion\Application\Services\CatalogoImportadores;
use App\Modules\Importacion\Domain\Enums\TipoImportacion;
use App\Modules\Importacion\Domain\Esquemas\CasosEsquema;
use App\Modules\Importacion\Domain\Esquemas\CompaniasEsquema;
use App\Modules\Importacion\Domain\Esquemas\MarcasModelosEsquema;
use App\Modules\Importacion\Domain\Esquemas\MensajesTrackingEsquema;
use App\Modules\Importacion\Domain\Esquemas\PlanillaBuscadorEsquema;
use App\Modules\Importacion\Domain\Esquemas\PosicionesEsquema;
use App\Modules\Importacion\Domain\Esquemas\StockEsquema;
use App\Modules\Importacion\Domain\Esquemas\TramitadoresEsquema;
use App\Modules\Importacion\Domain\Esquemas\TransportesEsquema;
use App\Modules\Importacion\Domain\Esquemas\VentasSistemaViejoEsquema;
use App\Modules\Importacion\Domain\Planilla\LectorPlanilla;
use App\Modules\Importacion\Domain\Ports\EscritorInformeRechazos;
use App\Modules\Importacion\Domain\Ports\MapeoLegadoRepository;
use App\Modules\Importacion\Infrastructure\Console\AplicarImportacionCommand;
use App\Modules\Importacion\Infrastructure\Console\CorridasImportacionCommand;
use App\Modules\Importacion\Infrastructure\Console\EjecutarImportacionCommand;
use App\Modules\Importacion\Infrastructure\Console\EnsayarImportacionCommand;
use App\Modules\Importacion\Infrastructure\Console\InformeImportacionCommand;
use App\Modules\Importacion\Infrastructure\Console\InspeccionarPlanillaCommand;
use App\Modules\Importacion\Infrastructure\Destinos\CasosDestino;
use App\Modules\Importacion\Infrastructure\Destinos\CompaniasDestino;
use App\Modules\Importacion\Infrastructure\Destinos\MarcasModelosDestino;
use App\Modules\Importacion\Infrastructure\Destinos\MensajesTrackingDestino;
use App\Modules\Importacion\Infrastructure\Destinos\PlanillaBuscadorDestino;
use App\Modules\Importacion\Infrastructure\Destinos\PosicionesDestino;
use App\Modules\Importacion\Infrastructure\Destinos\StockDestino;
use App\Modules\Importacion\Infrastructure\Destinos\TramitadoresDestino;
use App\Modules\Importacion\Infrastructure\Destinos\TransportesDestino;
use App\Modules\Importacion\Infrastructure\Destinos\VentasSistemaViejoDestino;
use App\Modules\Importacion\Infrastructure\Informe\InformeRechazosCsv;
use App\Modules\Importacion\Infrastructure\Persistence\EloquentMapeoLegadoRepository;
use App\Modules\Importacion\Infrastructure\Planilla\LectorPlanillaArchivo;
use App\Shared\Modules\ModuleServiceProvider;
use Illuminate\Contracts\Container\Container;

final class ImportacionServiceProvider extends ModuleServiceProvider
{
    /**
     * Los importadores enchufados: tipo → esquema (valida) + destino (escribe vía el Contract del dueño).
     * Las planillas de las próximas historias (casos, stock, posiciones, buscador, precios…) se suman acá.
     */
    private const array IMPORTADORES = [
        TipoImportacion::MarcasModelos->value => ['esquema' => MarcasModelosEsquema::class, 'destino' => MarcasModelosDestino::class],
        TipoImportacion::Companias->value => ['esquema' => CompaniasEsquema::class, 'destino' => CompaniasDestino::class],
        TipoImportacion::Tramitadores->value => ['esquema' => TramitadoresEsquema::class, 'destino' => TramitadoresDestino::class],
        TipoImportacion::Transportes->value => ['esquema' => TransportesEsquema::class, 'destino' => TransportesDestino::class],
        TipoImportacion::MensajesTracking->value => ['esquema' => MensajesTrackingEsquema::class, 'destino' => MensajesTrackingDestino::class],
        TipoImportacion::Casos->value => ['esquema' => CasosEsquema::class, 'destino' => CasosDestino::class],
        TipoImportacion::Stock->value => ['esquema' => StockEsquema::class, 'destino' => StockDestino::class],
        TipoImportacion::PosicionesSector->value => ['esquema' => PosicionesEsquema::class, 'destino' => PosicionesDestino::class],
        TipoImportacion::VentasSistemaViejo->value => ['esquema' => VentasSistemaViejoEsquema::class, 'destino' => VentasSistemaViejoDestino::class],
        TipoImportacion::PlanillaBuscador->value => ['esquema' => PlanillaBuscadorEsquema::class, 'destino' => PlanillaBuscadorDestino::class],
    ];

    public function register(): void
    {
        parent::register();

        $this->app->bind(LectorPlanilla::class, LectorPlanillaArchivo::class);
        $this->app->bind(EscritorInformeRechazos::class, InformeRechazosCsv::class);
        $this->app->bind(MapeoLegadoRepository::class, EloquentMapeoLegadoRepository::class);
        $this->app->singleton(
            CatalogoImportadores::class,
            static fn (Container $app): CatalogoImportadores => new CatalogoImportadores($app, self::IMPORTADORES),
        );
    }

    public function boot(): void
    {
        parent::boot();

        if ($this->app->runningInConsole()) {
            $this->commands([
                EnsayarImportacionCommand::class,
                EjecutarImportacionCommand::class,
                AplicarImportacionCommand::class,
                InformeImportacionCommand::class,
                InspeccionarPlanillaCommand::class,
                CorridasImportacionCommand::class,
            ]);
        }
    }
}
