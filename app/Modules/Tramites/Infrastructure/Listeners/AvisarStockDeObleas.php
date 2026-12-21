<?php

declare(strict_types=1);

namespace App\Modules\Tramites\Infrastructure\Listeners;

use App\Modules\Avisos\Contracts\Avisador;
use App\Modules\Avisos\Contracts\AvisoParaPersonas;
use App\Modules\Avisos\Contracts\DestinatariosDeAvisos;
use App\Modules\Identidad\Contracts\DirectorioDePersonas;
use App\Modules\Tramites\Contracts\TramitesPermiso;
use App\Modules\Tramites\Events\StockDeObleasBajo;
use Illuminate\Contracts\Queue\ShouldQueue;

/** Para reponer antes de quedarse sin obleas con una baja lista (§6.3). */
final class AvisarStockDeObleas implements ShouldQueue
{
    private const string TIPO = 'stock_obleas_bajo';

    public string $queue = 'avisos';

    public int $tries = 5;

    public function __construct(
        private readonly Avisador $avisador,
        private readonly DestinatariosDeAvisos $destinatarios,
        private readonly DirectorioDePersonas $personas,
    ) {}

    public function handle(StockDeObleasBajo $evento): void
    {
        $personas = $this->destinatarios->personasPara(self::TIPO) ?: $this->personas->conPermiso(TramitesPermiso::Obleas->value);

        if ($personas !== []) {
            $this->avisador->avisar(new AvisoParaPersonas(
                tipo: self::TIPO,
                titulo: 'Quedan pocas obleas: conviene reponer',
                cuerpo: "Hay {$evento->disponibles} disponibles y por mes se usan unas {$evento->nivel}, según los vehículos que ingresaron y las piezas que se piden.",
                userIds: $personas,
                idempotencyKey: self::TIPO.":{$evento->semana}",
            ));
        }
    }
}
