<?php

declare(strict_types=1);

namespace App\Modules\Stock\Infrastructure\Autorizaciones;

use App\Modules\Identidad\Contracts\AutorizacionResuelta;
use App\Modules\Identidad\Contracts\ManejadorDeAutorizacion;
use App\Modules\Stock\Contracts\StockPermiso;
use App\Modules\Stock\Domain\Enums\MaquinaPieza;
use App\Modules\Stock\Domain\Enums\SituacionPieza;
use App\Modules\Stock\Domain\Models\Pieza;
use App\Modules\Stock\Domain\Models\PiezaHistorial;
use App\Modules\Stock\Infrastructure\Jobs\ProyectarMostradorJob;
use App\Shared\Exceptions\ReglaDeNegocioException;
use Carbon\CarbonImmutable;

/**
 * El ajuste de stock que nace del rechazo de una orden (§6.4, §6.5): la pieza deja de figurar en el vehículo
 * recién cuando un superior lo aprueba, y queda en su historia con la autorización. Lo pide Ordenes al rechazar.
 * El cliente puede configurar que no pida autorización (D-149: configurable).
 */
final class AjusteDeStockPorRechazo implements ManejadorDeAutorizacion
{
    public const string TIPO = 'ajuste_stock_rechazo';

    public const string SUJETO = 'pieza';

    public function tipo(): string
    {
        return self::TIPO;
    }

    public function nombre(): string
    {
        return 'Corregir el stock por el rechazo de una orden';
    }

    public function permisoQueAutoriza(): StockPermiso
    {
        return StockPermiso::AprobarAjuste;
    }

    public function sePuedeDesactivar(): bool
    {
        return true;
    }

    public function alAprobar(AutorizacionResuelta $autorizacion): void
    {
        $pieza = Pieza::query()->whereKey($autorizacion->sujeto->id)->lockForUpdate()->firstOrFail();

        if ($pieza->situacion !== SituacionPieza::Puesta) {
            throw new ReglaDeNegocioException('pieza_no_esta_en_el_vehiculo', 'La pieza ya no figura puesta en el vehículo: el stock no se corrige. Rechazá el pedido.');
        }

        $pieza->forceFill(['situacion' => SituacionPieza::DadaDeBaja, 'updated_by' => $autorizacion->actor->userId()])->save();

        $orden = $autorizacion->datos['orden_uuid'] ?? null;
        PiezaHistorial::query()->create([
            'pieza_id' => $pieza->id,
            'maquina' => MaquinaPieza::Situacion,
            'desde' => SituacionPieza::Puesta->value,
            'hacia' => SituacionPieza::DadaDeBaja->value,
            'motivo' => mb_substr($autorizacion->motivoSolicitud, 0, 255),
            'referencia_tipo' => is_string($orden) ? 'orden_desarme' : null,
            'referencia_id' => is_string($orden) ? $orden : null,
            'autorizacion_id' => $autorizacion->id,
            'created_at' => CarbonImmutable::now(),
            'created_by' => $autorizacion->actor->userId(),
        ]);

        dispatch(ProyectarMostradorJob::deLaPieza($pieza->id));
    }

    public function alRechazar(AutorizacionResuelta $autorizacion): void {}
}
