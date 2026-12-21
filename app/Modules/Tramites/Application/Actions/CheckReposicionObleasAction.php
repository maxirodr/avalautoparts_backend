<?php

declare(strict_types=1);

namespace App\Modules\Tramites\Application\Actions;

use App\Modules\Tramites\Application\Queries\StockDeObleasQuery;
use App\Modules\Tramites\Events\StockDeObleasBajo;
use App\Shared\Calendario\CalendarioHabil;
use Carbon\CarbonImmutable;

/** Mira todos los días si las obleas alcanzan (§6.3). Avisa una vez por semana mientras falten. */
final readonly class CheckReposicionObleasAction
{
    public function __construct(private StockDeObleasQuery $stock) {}

    /** @return int cuántas faltan para el nivel */
    public function execute(): int
    {
        $reposicion = $this->stock->reposicion();
        if (! $reposicion['reponer']) {
            return 0;
        }

        event(new StockDeObleasBajo($reposicion['disponibles'], $reposicion['nivel'], CarbonImmutable::now(CalendarioHabil::ZONA_HORARIA)->format('o-W')));

        return $reposicion['nivel'] - $reposicion['disponibles'];
    }
}
