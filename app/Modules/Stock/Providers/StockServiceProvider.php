<?php

declare(strict_types=1);

namespace App\Modules\Stock\Providers;

use App\Modules\Predio\Events\VehiculoIdentificado;
use App\Modules\Predio\Events\VehiculoRecibido;
use App\Modules\Stock\Domain\Enums\ConfirmacionPieza;
use App\Modules\Stock\Domain\Enums\EstadoConservacion;
use App\Modules\Stock\Domain\Enums\HabilitacionPieza;
use App\Modules\Stock\Domain\Enums\SituacionPieza;
use App\Modules\Stock\Infrastructure\Listeners\CargarPiezasAlIdentificar;
use App\Modules\Stock\Infrastructure\Listeners\CargarPiezasAlRecibir;
use App\Shared\Modules\ModuleServiceProvider;
use Illuminate\Support\Facades\Event;

final class StockServiceProvider extends ModuleServiceProvider
{
    public function boot(): void
    {
        parent::boot();

        Event::listen(VehiculoRecibido::class, CargarPiezasAlRecibir::class);
        Event::listen(VehiculoIdentificado::class, CargarPiezasAlIdentificar::class);
    }

    protected function estados(): array
    {
        return [ConfirmacionPieza::class, HabilitacionPieza::class, SituacionPieza::class, EstadoConservacion::class];
    }
}
