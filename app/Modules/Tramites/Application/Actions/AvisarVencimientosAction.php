<?php

declare(strict_types=1);

namespace App\Modules\Tramites\Application\Actions;

use App\Modules\Tramites\Contracts\TramitesParametro;
use App\Modules\Tramites\Domain\Models\Tramite;
use App\Modules\Tramites\Events\TramitePorVencer;
use App\Shared\Calendario\CalendarioHabil;
use App\Shared\Parametros\Parametros;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Collection;

/**
 * La alarma de los 365 días (§6.3): los trámites sin finalizar que entraron en alguno de los avisos (90 y 30 días de
 * arranque). Corre todos los días; cada aviso sale una sola vez, porque su clave es el trámite, la fecha y el umbral.
 */
final readonly class AvisarVencimientosAction
{
    public function __construct(private Parametros $parametros) {}

    /** @return int cuántos trámites están dentro de algún aviso */
    public function execute(): int
    {
        $umbrales = array_map('intval', $this->parametros->lista(TramitesParametro::Alarma365DiasAviso));
        if ($umbrales === []) {
            return 0;
        }
        sort($umbrales);
        $cuantos = 0;

        Tramite::query()->sinFinalizar()
            ->whereNotNull('vence_tramite_at')
            ->where('vence_tramite_at', '<=', CarbonImmutable::now()->addDays(max($umbrales)))
            ->chunkById(200, function (Collection $tramites) use ($umbrales, &$cuantos): void {
                foreach ($tramites as $tramite) {
                    $faltan = $tramite->diasParaVencer() ?? 0;
                    // El más cercano que ya se cumplió: si entra tarde al sistema, sale un aviso y no dos.
                    foreach ($umbrales as $umbral) {
                        if ($faltan <= $umbral) {
                            $vence = $tramite->vence_tramite_at?->setTimezone(CalendarioHabil::ZONA_HORARIA)->toDateString() ?? '';
                            event(new TramitePorVencer($tramite->caso_id, $tramite->uuid, $vence, $umbral));
                            $cuantos++;
                            break;
                        }
                    }
                }
            });

        return $cuantos;
    }
}
