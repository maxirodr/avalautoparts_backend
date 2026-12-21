<?php

declare(strict_types=1);

namespace App\Modules\Casos\Providers;

use App\Modules\Casos\Contracts\CasoBloqueos;
use App\Modules\Casos\Contracts\CasoLookup;
use App\Modules\Casos\Contracts\DatosDeVehiculos;
use App\Modules\Casos\Contracts\DirectorioTramitadores;
use App\Modules\Casos\Contracts\NumerosDeFabrica;
use App\Modules\Casos\Contracts\PiezasPedidasDelCaso;
use App\Modules\Casos\Contracts\RegistrarCasoPorIdentificar;
use App\Modules\Casos\Contracts\RegistroCompanias;
use App\Modules\Casos\Contracts\RegistroMarcasModelos;
use App\Modules\Casos\Contracts\RegistroTransportes;
use App\Modules\Casos\Domain\Enums\CasoEstado;
use App\Modules\Casos\Domain\Enums\EstadoPago;
use App\Modules\Casos\Domain\Enums\TipoHito;
use App\Modules\Casos\Infrastructure\Contracts\CasosPorEloquent;
use App\Modules\Casos\Infrastructure\Contracts\DatosDeVehiculosPorEloquent;
use App\Modules\Casos\Infrastructure\Contracts\NumerosDeFabricaPorEloquent;
use App\Modules\Casos\Infrastructure\Contracts\RegistroDeCasoPorIdentificar;
use App\Modules\Casos\Infrastructure\Contracts\RegistroDeMaestros;
use App\Shared\Modules\ModuleServiceProvider;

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
        $this->app->bind(RegistrarCasoPorIdentificar::class, RegistroDeCasoPorIdentificar::class);
        $this->app->bind(NumerosDeFabrica::class, NumerosDeFabricaPorEloquent::class);
    }

    protected function estados(): array
    {
        return [CasoEstado::class, EstadoPago::class, TipoHito::class];
    }
}
