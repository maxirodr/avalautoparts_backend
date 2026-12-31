<?php

declare(strict_types=1);

namespace App\Modules\Stock\Infrastructure\Contracts;

use App\Modules\Stock\Contracts\AjusteDeStockPorRechazo;
use App\Modules\Stock\Domain\Enums\ConfirmacionPieza;
use App\Modules\Stock\Domain\Enums\MaquinaPieza;
use App\Modules\Stock\Domain\Enums\SituacionPieza;
use App\Modules\Stock\Domain\Models\Pieza;
use App\Modules\Stock\Domain\Models\PiezaHistorial;
use App\Modules\Stock\Events\PiezaMovida;
use App\Shared\Exceptions\ReglaDeNegocioException;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

final readonly class AjusteDeStockPorRechazoPorEloquent implements AjusteDeStockPorRechazo
{
    public const string REFERENCIA = 'rechazo_orden';

    private const int MOTIVO_MAX = 255;

    public function aplicar(string $piezaUuid, string $ordenUuid, string $motivo, ?int $autorizacionId, ?int $actorId): void
    {
        DB::transaction(function () use ($piezaUuid, $ordenUuid, $motivo, $autorizacionId, $actorId): void {
            $pieza = Pieza::query()->where('uuid', $piezaUuid)->lockForUpdate()->firstOrFail();
            $yaEstaba = PiezaHistorial::query()->where(['pieza_id' => $pieza->id, 'referencia_tipo' => self::REFERENCIA, 'referencia_id' => $ordenUuid])->exists();
            if ($yaEstaba) {
                return;
            }
            if ($pieza->situacion !== SituacionPieza::Puesta || $pieza->confirmacion === ConfirmacionPieza::Descartada) {
                throw new ReglaDeNegocioException('pieza_no_esta_puesta', 'La pieza ya no figura puesta en el vehículo: el stock no se corrige. Rechazá el pedido.');
            }

            $pieza->forceFill(['situacion' => SituacionPieza::DadaDeBaja, 'updated_by' => $actorId])->save();

            PiezaHistorial::query()->create([
                'pieza_id' => $pieza->id,
                'maquina' => MaquinaPieza::Situacion,
                'desde' => SituacionPieza::Puesta->value,
                'hacia' => SituacionPieza::DadaDeBaja->value,
                'motivo' => mb_substr($motivo, 0, self::MOTIVO_MAX),
                'referencia_tipo' => self::REFERENCIA,
                'referencia_id' => $ordenUuid,
                'autorizacion_id' => $autorizacionId,
                'created_at' => CarbonImmutable::now(),
                'created_by' => $actorId,
            ]);
            event(new PiezaMovida($pieza->id, $pieza->caso_id));
        });
    }
}
