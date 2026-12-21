<?php

declare(strict_types=1);

namespace App\Modules\Tramites\Application\Actions;

use App\Modules\Tramites\Domain\Models\PiezaCatalogo;
use App\Modules\Tramites\Domain\Models\PiezaCatalogoVigencia;
use App\Shared\Calendario\CalendarioHabil;
use Carbon\CarbonImmutable;

/** Pone en marcha los cambios del catálogo programados para hoy (§6.3). Se puede correr las veces que haga falta. */
final readonly class ApplyVigenciasDelCatalogoAction
{
    /** @return int cuántas piezas cambiaron */
    public function execute(): int
    {
        $hoy = CarbonImmutable::now(CalendarioHabil::ZONA_HORARIA)->toDateString();
        $cambiaron = 0;

        foreach ([true, false] as $pedida) {
            $cambiaron += PiezaCatalogo::query()->where('activo', ! $pedida)
                ->whereIn('id', PiezaCatalogoVigencia::query()->delDia($hoy)->where('pedida', $pedida)->select('pieza_catalogo_id'))
                ->update(['activo' => $pedida]);
        }

        return $cambiaron;
    }
}
