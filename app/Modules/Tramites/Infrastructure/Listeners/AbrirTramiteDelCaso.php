<?php

declare(strict_types=1);

namespace App\Modules\Tramites\Infrastructure\Listeners;

use App\Modules\Casos\Events\CasoRegistrado;
use App\Modules\Tramites\Application\Actions\OpenTramiteAction;

/** **Sync**, en la transacción del alta: no puede haber un 04D o un IPV sin su trámite a la vista. */
final readonly class AbrirTramiteDelCaso
{
    public function __construct(private OpenTramiteAction $abrir) {}

    public function handle(CasoRegistrado $evento): void
    {
        $this->abrir->execute($evento->casoId, $evento->tipoCaso, $evento->piezasPedidas, $evento->actorId);
    }
}
