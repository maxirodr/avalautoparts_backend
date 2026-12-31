<?php

declare(strict_types=1);

namespace App\Modules\Ordenes\Infrastructure\Autorizaciones;

use App\Modules\Identidad\Contracts\AutorizacionResuelta;
use App\Modules\Identidad\Contracts\ManejadorDeAutorizacion;
use App\Modules\Ordenes\Application\Actions\RechazarOrdenAction;
use App\Modules\Ordenes\Domain\Enums\EstadoAjusteDeStock;
use App\Modules\Ordenes\Domain\Models\OrdenDesarme;
use App\Modules\Ordenes\Domain\Models\RechazoOrden;
use App\Modules\Stock\Contracts\AjusteDeStockPorRechazo;
use App\Modules\Stock\Contracts\PiezasParaDesarmar;
use App\Modules\Stock\Contracts\StockPermiso;
use App\Shared\Exceptions\ReglaDeNegocioException;

/**
 * §6.5 y C.4 «Aprobar el ajuste / Rechazarlo»: la corrección de stock que nace de un rechazo (la pieza estaba rota o
 * no está en el vehículo) espera a un superior. Aprobada, Stock la aplica por su contrato y queda en la historia de la
 * pieza con la autorización; no aprobada, la pieza sigue figurando en el vehículo. Esta aprobación no se apaga:
 * `ajustes_stock` no admite un ajuste por rechazo aplicado sin su autorización (`chk_ajustes_rechazo`, DN-86).
 */
final readonly class AjusteDeStockDelRechazo implements ManejadorDeAutorizacion
{
    public function __construct(
        private AjusteDeStockPorRechazo $ajuste,
        private PiezasParaDesarmar $piezas,
    ) {}

    public function tipo(): string
    {
        return RechazarOrdenAction::TIPO_AJUSTE;
    }

    public function nombre(): string
    {
        return 'Corregir el stock por el rechazo de una orden';
    }

    public function permisoQueAutoriza(): StockPermiso
    {
        return StockPermiso::AprobarAjuste;
    }

    /** El documento la exige («necesita la aprobación de un superior antes de aplicarse») y la base no deja aplicarlo sin ella. */
    public function sePuedeDesactivar(): bool
    {
        return false;
    }

    public function alAprobar(AutorizacionResuelta $autorizacion): void
    {
        $rechazo = $this->pendiente($autorizacion);
        if ($rechazo === null) {
            return;
        }

        if ($autorizacion->id === null) {
            throw new ReglaDeNegocioException('ajuste_sin_autorizacion', 'Este ajuste de stock necesita la aprobación de un superior.');
        }

        [$orden, $piezaUuid] = $this->ordenYPieza($rechazo);
        $this->ajuste->aplicar($piezaUuid, $orden->uuid, $autorizacion->id, $autorizacion->actor->userId());
        $rechazo->forceFill(['ajuste' => EstadoAjusteDeStock::Aplicado])->save();
    }

    public function alRechazar(AutorizacionResuelta $autorizacion): void
    {
        $rechazo = $this->pendiente($autorizacion);
        if ($rechazo === null) {
            return;
        }

        [$orden, $piezaUuid] = $this->ordenYPieza($rechazo);
        $this->ajuste->descartar($piezaUuid, $orden->uuid, $autorizacion->motivoResolucion, $autorizacion->actor->userId());
        $rechazo->forceFill(['ajuste' => EstadoAjusteDeStock::NoAprobado])->save();
    }

    /** @return array{OrdenDesarme, string} */
    private function ordenYPieza(RechazoOrden $rechazo): array
    {
        $orden = OrdenDesarme::query()->findOrFail($rechazo->orden_id);
        $pieza = $this->piezas->porIds([$orden->pieza_id])[$orden->pieza_id]
            ?? throw new ReglaDeNegocioException('pieza_inexistente', 'La pieza de esa orden ya no está en el stock.');

        return [$orden, $pieza->uuid];
    }

    private function pendiente(AutorizacionResuelta $autorizacion): ?RechazoOrden
    {
        return RechazoOrden::query()->where('orden_id', $autorizacion->sujeto->id)
            ->where('ajuste', EstadoAjusteDeStock::Pendiente->value)->lockForUpdate()->first();
    }
}
