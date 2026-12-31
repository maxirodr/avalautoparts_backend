<?php

declare(strict_types=1);

namespace App\Modules\Casos\Application\Services;

use App\Modules\Casos\Domain\Enums\EstadoPago;
use App\Modules\Casos\Domain\Enums\TipoHito;
use App\Modules\Casos\Domain\Models\Caso;
use Carbon\CarbonImmutable;

/** Cambia el estado de pago de la unidad (§6.1) dentro de la transacción de quien llama. */
final readonly class PagoDelCaso
{
    public function __construct(
        private HitosDelCaso $hitos,
        private PaseAlHistorico $historico,
    ) {}

    /**
     * `$avisar`: el pago suelto le avisa al tramitador; el de una orden de pago no, porque la orden manda un solo aviso.
     */
    public function pasarA(Caso $caso, EstadoPago $estado, ?CarbonImmutable $fecha, int $actorId, bool $avisar = true): void
    {
        if ($caso->estado_pago === $estado) {
            return;
        }

        $caso->update(['estado_pago' => $estado, 'updated_by' => $actorId]);

        // Un caso anulado o cerrado también se paga; su recorrido ya no suma movimientos.
        if ($estado === EstadoPago::Pagado && $caso->estado->esDeTrabajo()) {
            $this->hitos->registrar($caso, TipoHito::Pago, $fecha, null, $actorId, avisar: $avisar);
            // Si ya estaba compactado y el pago era lo último abierto, pasa al histórico (§6.4).
            $this->historico->evaluar($caso, $actorId);
        }
    }
}
