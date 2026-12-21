<?php

declare(strict_types=1);

namespace App\Modules\Casos\Infrastructure\Listeners;

use App\Modules\Casos\Application\Services\HitosDelCaso;
use App\Modules\Casos\Domain\Enums\TipoHito;
use App\Modules\Casos\Domain\Models\Caso;
use App\Modules\Tramites\Events\TramiteEnviado;
use App\Modules\Tramites\Events\TramiteFinalizado;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Support\Facades\DB;

/**
 * El envío al ente y su aprobación quedan como movimientos del caso (§6.1), con su aviso, sin cargarlos dos veces:
 * si ese movimiento ya está (a mano, o porque la tarea se repitió), no se agrega otro.
 */
final class RegistrarMovimientoDelTramite implements ShouldQueue
{
    public int $tries = 5;

    public function __construct(private readonly HitosDelCaso $hitos) {}

    public function handle(TramiteEnviado|TramiteFinalizado $evento): void
    {
        $tipo = $evento instanceof TramiteEnviado ? TipoHito::EnvioEnte : TipoHito::AprobacionEnte;

        DB::transaction(function () use ($evento, $tipo): void {
            $caso = Caso::query()->whereKey($evento->casoId)->lockForUpdate()->firstOrFail();

            if ($caso->estado->esDeTrabajo() && ! $caso->hitos()->where('tipo', $tipo)->exists()) {
                $this->hitos->registrar($caso, $tipo, null, null, $evento->actorId);
            }
        });
    }
}
