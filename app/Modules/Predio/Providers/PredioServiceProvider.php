<?php

declare(strict_types=1);

namespace App\Modules\Predio\Providers;

use App\Modules\Predio\Contracts\Ubicaciones;
use App\Modules\Predio\Infrastructure\UbicacionesEloquent;
use App\Shared\Modules\ModuleServiceProvider;

final class PredioServiceProvider extends ModuleServiceProvider
{
    public function register(): void
    {
        parent::register();

        $this->app->bind(Ubicaciones::class, UbicacionesEloquent::class);
    }
}
