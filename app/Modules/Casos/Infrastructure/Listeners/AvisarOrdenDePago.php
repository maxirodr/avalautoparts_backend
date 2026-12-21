<?php

declare(strict_types=1);

namespace App\Modules\Casos\Infrastructure\Listeners;

use App\Modules\Avisos\Contracts\AvisadorDeTramitadores;
use App\Modules\Avisos\Contracts\AvisoParaTramitadores;
use App\Modules\Avisos\Contracts\SujetoDelAviso;
use App\Modules\Casos\Domain\Models\Caso;
use App\Modules\Casos\Domain\Models\OrdenPago;
use App\Modules\Casos\Events\OrdenDePagoConfirmada;
use Illuminate\Contracts\Queue\ShouldQueue;

/** Una orden de pago manda un solo aviso, cubra las facturas y los vehículos que cubra (§6.1). */
final class AvisarOrdenDePago implements ShouldQueue
{
    public const string TIPO = 'orden_de_pago';

    public string $queue = 'avisos';

    public function __construct(private readonly AvisadorDeTramitadores $avisador) {}

    public function handle(OrdenDePagoConfirmada $evento): void
    {
        $orden = OrdenPago::query()->with('facturas.casos.vehiculo')->where('uuid', $evento->ordenUuid)->first();

        if ($orden === null || $orden->compania_id === null) {
            return;
        }

        $vehiculos = $orden->facturas->flatMap->casos->unique('id')
            ->map(static fn (Caso $c): string => trim("RP {$c->rp} {$c->vehiculo?->dominio}"));

        $this->avisador->avisarATramitadores(new AvisoParaTramitadores(
            $orden->compania_id,
            self::TIPO,
            [
                'numero' => $orden->numero,
                'fecha' => $orden->fecha->format('d/m/Y'),
                'importe' => '$ '.number_format($orden->importe_total / 100, 2, ',', '.'),
                'facturas' => $orden->facturas->pluck('numero')->implode(', '),
                'vehiculos' => $vehiculos->implode(', '),
            ],
            self::TIPO.":{$orden->uuid}",
            new SujetoDelAviso('orden_pago', $orden->uuid),
        ));
    }
}
