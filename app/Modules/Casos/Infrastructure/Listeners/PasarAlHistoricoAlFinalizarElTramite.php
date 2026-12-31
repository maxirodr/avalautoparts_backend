<?php

declare(strict_types=1);

namespace App\Modules\Casos\Infrastructure\Listeners;

use App\Modules\Casos\Application\Services\PaseAlHistorico;
use App\Modules\Casos\Domain\Models\Caso;
use App\Modules\Tramites\Events\TramiteFinalizado;
use Illuminate\Support\Facades\DB;

/** El trámite de las piezas era lo último abierto de un vehículo ya compactado: el caso pasa al histórico (§6.4). */
final readonly class PasarAlHistoricoAlFinalizarElTramite
{
    public function __construct(private PaseAlHistorico $pase) {}

    public function handle(TramiteFinalizado $evento): void
    {
        DB::transaction(function () use ($evento): void {
            $caso = Caso::query()->whereKey($evento->casoId)->lockForUpdate()->first();
            if ($caso !== null) {
                $this->pase->evaluar($caso, $evento->actorId);
            }
        });
    }
}
