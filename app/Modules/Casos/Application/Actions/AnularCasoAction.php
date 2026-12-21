<?php

declare(strict_types=1);

namespace App\Modules\Casos\Application\Actions;

use App\Modules\Casos\Application\Services\CambioDeEstadoCaso;
use App\Modules\Casos\Application\Services\HitosDelCaso;
use App\Modules\Casos\Domain\Enums\CasoEstado;
use App\Modules\Casos\Domain\Enums\TipoHito;
use App\Modules\Casos\Domain\Models\Caso;
use Illuminate\Support\Facades\DB;

/**
 * El caso se cae (§6.1): queda anulado con su motivo y quién lo autorizó. El RP se conserva y nunca se reutiliza, sale
 * de las listas de trabajo y mantiene su historia, su pago y su factura. El movimiento le avisa a la compañía.
 */
final readonly class AnularCasoAction
{
    public function __construct(
        private CambioDeEstadoCaso $estados,
        private HitosDelCaso $hitos,
    ) {}

    public function execute(int $casoId, string $motivo, int $pedidaPor, ?int $autorizadaPor, ?int $autorizacionId): void
    {
        DB::transaction(function () use ($casoId, $motivo, $pedidaPor, $autorizadaPor, $autorizacionId): void {
            $caso = Caso::query()->whereKey($casoId)->lockForUpdate()->firstOrFail();

            $caso->anulado_at = now();
            $caso->anulado_por = $pedidaPor;
            $caso->anulado_motivo = $motivo;
            $caso->anulado_autorizado_por = $autorizadaPor;
            $caso->anulado_autorizacion_id = $autorizacionId;
            $this->estados->aplicar($caso, CasoEstado::Anulado, $pedidaPor, $motivo, $autorizacionId);
            $this->hitos->registrar($caso, TipoHito::Anulacion, null, $motivo, $pedidaPor);
        });
    }
}
