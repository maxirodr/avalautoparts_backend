<?php

declare(strict_types=1);

namespace App\Modules\Stock\Providers;

use App\Modules\Stock\Domain\Enums\ConfirmacionPieza;
use App\Modules\Stock\Domain\Enums\EstadoConservacion;
use App\Modules\Stock\Domain\Enums\HabilitacionPieza;
use App\Modules\Stock\Domain\Enums\SituacionPieza;
use App\Shared\Modules\ModuleServiceProvider;

final class StockServiceProvider extends ModuleServiceProvider
{
    protected function estados(): array
    {
        return [ConfirmacionPieza::class, HabilitacionPieza::class, SituacionPieza::class, EstadoConservacion::class];
    }
}
