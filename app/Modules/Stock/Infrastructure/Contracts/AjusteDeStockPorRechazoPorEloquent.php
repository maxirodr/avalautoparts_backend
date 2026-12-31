<?php

declare(strict_types=1);

namespace App\Modules\Stock\Infrastructure\Contracts;

use App\Modules\Stock\Application\Services\HistorialDePieza;
use App\Modules\Stock\Application\Services\LugarDePieza;
use App\Modules\Stock\Contracts\AjusteDeStockPorRechazo;
use App\Modules\Stock\Domain\Enums\ConfirmacionPieza;
use App\Modules\Stock\Domain\Enums\EstadoFaltante;
use App\Modules\Stock\Domain\Enums\MaquinaPieza;
use App\Modules\Stock\Domain\Enums\OrigenAjusteStock;
use App\Modules\Stock\Domain\Enums\OrigenFaltante;
use App\Modules\Stock\Domain\Enums\ResolucionFaltante;
use App\Modules\Stock\Domain\Enums\SituacionPieza;
use App\Modules\Stock\Domain\Enums\TipoAjusteStock;
use App\Modules\Stock\Domain\Models\AjusteStock;
use App\Modules\Stock\Domain\Models\Faltante;
use App\Modules\Stock\Domain\Models\Pieza;
use App\Modules\Stock\Domain\Models\PiezaHistorial;
use App\Modules\Stock\Events\FaltanteRegistrado;
use App\Modules\Stock\Events\PiezaMovida;
use App\Shared\Exceptions\ReglaDeNegocioException;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * Sobre las tablas del control de faltantes (`faltantes`, `ajustes_stock`): la diferencia nace con origen
 * `rechazo_orden` y espera la aprobación; la base no deja aplicar ese ajuste sin autorización (`chk_ajustes_rechazo`).
 * La orden queda en la historia de la pieza (`referencia_tipo = rechazo_orden`), que es lo que hace idempotente cada paso.
 */
final readonly class AjusteDeStockPorRechazoPorEloquent implements AjusteDeStockPorRechazo
{
    public const string REFERENCIA = 'rechazo_orden';

    private const int TEXTO_MAX = 255;

    private const int LUGAR_MAX = 160;

    public function __construct(
        private HistorialDePieza $historial,
        private LugarDePieza $lugares,
    ) {}

    public function pedir(string $piezaUuid, string $ordenUuid, string $motivo, int $actorId, ?string $autorizacionUuid = null): void
    {
        DB::transaction(function () use ($piezaUuid, $ordenUuid, $motivo, $actorId, $autorizacionUuid): void {
            $pieza = $this->pieza($piezaUuid);
            // Una pieza tiene una sola diferencia abierta a la vez: si ya hay una, es esa.
            $abierta = Faltante::query()->where('pieza_id', $pieza->id)->where('estado', '!=', EstadoFaltante::Resuelto->value)->exists();
            if ($abierta || ! $this->estaPuesta($pieza) || $this->yaPaso($pieza, $ordenUuid, MaquinaPieza::Faltante, 'registrado')) {
                return;
            }

            $faltante = Faltante::query()->create([
                'pieza_id' => $pieza->id,
                'origen' => OrigenFaltante::RechazoOrden,
                'motivo' => mb_substr(trim($motivo), 0, self::TEXTO_MAX),
                'el_sistema_decia' => mb_substr($this->lugares->texto($pieza), 0, self::LUGAR_MAX),
                'estado' => EstadoFaltante::EsperandoAprobacion,
                'autorizacion_uuid' => $autorizacionUuid,
                'created_by' => $actorId,
            ]);
            $this->historial->anotar($pieza, MaquinaPieza::Faltante, null, 'registrado', $actorId, $faltante->motivo, self::REFERENCIA, $ordenUuid);
            event(new FaltanteRegistrado($faltante->uuid, $pieza->uuid, $pieza->caso_id, OrigenFaltante::RechazoOrden->value));
        });
    }

    public function aplicar(string $piezaUuid, string $ordenUuid, int $autorizacionId, int $actorId): void
    {
        DB::transaction(function () use ($piezaUuid, $ordenUuid, $autorizacionId, $actorId): void {
            $pieza = $this->pieza($piezaUuid);
            if ($this->yaPaso($pieza, $ordenUuid, MaquinaPieza::Situacion, SituacionPieza::DadaDeBaja->value)) {
                return;
            }
            $this->tieneQueEstarPuesta($pieza);
            $faltante = $this->esperando($pieza);
            $motivo = $faltante->motivo ?? 'Rechazo de una orden de desarme';

            $pieza->forceFill(['situacion' => SituacionPieza::DadaDeBaja, 'updated_by' => $actorId])->save();
            PiezaHistorial::query()->create([
                'pieza_id' => $pieza->id,
                'maquina' => MaquinaPieza::Situacion,
                'desde' => SituacionPieza::Puesta->value,
                'hacia' => SituacionPieza::DadaDeBaja->value,
                'motivo' => mb_substr("Baja del stock: {$motivo}", 0, self::TEXTO_MAX),
                'referencia_tipo' => self::REFERENCIA,
                'referencia_id' => $ordenUuid,
                'autorizacion_id' => $autorizacionId,
                'created_at' => CarbonImmutable::now(),
                'created_by' => $actorId,
            ]);
            $ajuste = AjusteStock::query()->create([
                'pieza_id' => $pieza->id,
                'tipo' => TipoAjusteStock::Baja,
                'motivo' => $motivo,
                'origen' => OrigenAjusteStock::RechazoOrden,
                'autorizacion_id' => $autorizacionId,
                'aplicado_at' => CarbonImmutable::now(),
                'aplicado_por' => $actorId,
                'created_by' => $faltante->created_by ?? $actorId,
            ]);
            $this->cerrar($faltante, ResolucionFaltante::Baja, null, $ajuste->id, $actorId);
            event(new PiezaMovida($pieza->id, $pieza->caso_id));
        });
    }

    public function descartar(string $piezaUuid, string $ordenUuid, ?string $nota, int $actorId): void
    {
        DB::transaction(function () use ($piezaUuid, $ordenUuid, $nota, $actorId): void {
            $pieza = $this->pieza($piezaUuid);
            $faltante = $this->esperando($pieza);
            if ($faltante === null || ! $this->yaPaso($pieza, $ordenUuid, MaquinaPieza::Faltante, 'registrado')) {
                return;
            }

            $this->cerrar($faltante, ResolucionFaltante::Aparecio, $nota, null, $actorId);
            $this->historial->anotar($pieza, MaquinaPieza::Faltante, 'registrado', 'no_aprobado', $actorId,
                $nota === null ? null : mb_substr($nota, 0, self::TEXTO_MAX), self::REFERENCIA, $ordenUuid);
        });
    }

    private function pieza(string $uuid): Pieza
    {
        return Pieza::query()->with('estanteria')->where('uuid', $uuid)->lockForUpdate()->firstOrFail();
    }

    private function yaPaso(Pieza $pieza, string $ordenUuid, MaquinaPieza $maquina, string $hacia): bool
    {
        return PiezaHistorial::query()->where([
            'pieza_id' => $pieza->id, 'maquina' => $maquina->value, 'hacia' => $hacia,
            'referencia_tipo' => self::REFERENCIA, 'referencia_id' => $ordenUuid,
        ])->exists();
    }

    private function tieneQueEstarPuesta(Pieza $pieza): void
    {
        if (! $this->estaPuesta($pieza)) {
            throw new ReglaDeNegocioException('pieza_no_esta_puesta', 'La pieza ya no figura puesta en el vehículo: el stock no se corrige. Rechazá el pedido.');
        }
    }

    private function estaPuesta(Pieza $pieza): bool
    {
        return $pieza->situacion === SituacionPieza::Puesta && $pieza->confirmacion !== ConfirmacionPieza::Descartada;
    }

    private function esperando(Pieza $pieza): ?Faltante
    {
        return Faltante::query()->where('pieza_id', $pieza->id)->where('origen', OrigenFaltante::RechazoOrden->value)
            ->where('estado', EstadoFaltante::EsperandoAprobacion->value)->lockForUpdate()->first();
    }

    private function cerrar(?Faltante $faltante, ResolucionFaltante $resolucion, ?string $nota, ?int $ajusteId, int $actorId): void
    {
        $faltante?->forceFill([
            'estado' => EstadoFaltante::Resuelto,
            'resolucion' => $resolucion,
            'nota' => $nota === null ? null : mb_substr($nota, 0, self::TEXTO_MAX),
            'ajuste_stock_id' => $ajusteId,
            'resuelto_at' => CarbonImmutable::now(),
            'resuelto_por' => $actorId,
        ])->save();
    }
}
