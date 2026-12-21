<?php

declare(strict_types=1);

namespace App\Modules\Stock\Infrastructure\Listeners;

use App\Modules\Stock\Application\Actions\MarcarSoloVentaDirectaAction;
use App\Modules\Tramites\Events\ObleaPerdida;
use Illuminate\Contracts\Queue\ShouldQueue;

final class MarcarPiezaSinOblea implements ShouldQueue
{
    public int $tries = 5;

    public function __construct(private readonly MarcarSoloVentaDirectaAction $marcar) {}

    public function handle(ObleaPerdida $evento): void
    {
        $this->marcar->execute($evento->piezaId, $evento->actorId);
    }
}
