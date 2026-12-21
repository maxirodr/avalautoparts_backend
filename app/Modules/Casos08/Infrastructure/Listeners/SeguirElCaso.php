<?php

declare(strict_types=1);

namespace App\Modules\Casos08\Infrastructure\Listeners;

use App\Modules\Casos\Events\CasoEstadoCambiado;
use App\Modules\Casos\Events\CasoRegistrado;
use App\Modules\Casos08\Domain\Enums\Camino;
use App\Modules\Casos08\Domain\Models\Caso08;
use App\Modules\Casos08\Domain\Rules\RecorridoDel08;

/** El 08 entra por la misma lista que los demás casos (§6.11): su expediente se abre con el alta y se cierra con él. */
final class SeguirElCaso
{
    private const string FORMULARIO_08 = 'formulario_08';

    /** Sync, en la transacción del alta. */
    public function abrir(CasoRegistrado $evento): void
    {
        if ($evento->tipoCaso !== self::FORMULARIO_08) {
            return;
        }

        $robo = $evento->variante08 === RecorridoDel08::RECUPERO_ROBO;

        // En el recupero de robo la compañía factura siempre; en el pago por diferencia hay que determinarlo.
        Caso08::query()->firstOrCreate(['caso_id' => $evento->casoId], [
            'lleva_factura' => $robo ? true : null,
            'factura_determinada' => $robo,
            'camino' => $robo ? Camino::Largo : null,
            'created_by' => $evento->actorId,
            'updated_by' => $evento->actorId,
        ]);
    }

    /** El anulado y el que pasó al histórico salen de las listas de trabajo. */
    public function cerrar(CasoEstadoCambiado $evento): void
    {
        if (in_array($evento->estadoHacia, ['anulado', 'historico'], true)) {
            Caso08::query()->whereKey($evento->casoId)->whereNull('cerrado_at')->update(['cerrado_at' => now()]);
        }
    }
}
