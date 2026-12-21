<?php

declare(strict_types=1);

namespace App\Modules\Casos\Application\Actions;

use App\Modules\Casos\Application\Data\ArchivoSubido;
use App\Modules\Casos\Application\Services\ComprobantesDePago;
use App\Modules\Casos\Domain\Enums\TipoGasto;
use App\Modules\Casos\Domain\Models\Caso;
use App\Modules\Casos\Domain\Models\GastoCaso;
use App\Modules\Identidad\Contracts\HechoDeActividad;
use App\Modules\Identidad\Contracts\RegistradorDeActividad;
use App\Shared\Auth\Actor;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/** Los gastos del vehículo (§6.1). El que se cargó mal se quita, y queda registrado quién lo quitó y qué decía. */
final readonly class GastosDelCasoAction
{
    public function __construct(
        private ComprobantesDePago $comprobantes,
        private RegistradorDeActividad $actividad,
    ) {}

    public function agregar(string $casoUuid, TipoGasto $tipo, string $concepto, int $importe, CarbonImmutable $fecha, ?ArchivoSubido $comprobante, int $actorId): GastoCaso
    {
        return DB::transaction(function () use ($casoUuid, $tipo, $concepto, $importe, $fecha, $comprobante, $actorId): GastoCaso {
            $caso = Caso::query()->where('uuid', $casoUuid)->firstOrFail();
            $uuid = (string) Str::uuid7();

            return GastoCaso::query()->create([
                'uuid' => $uuid,
                'caso_id' => $caso->id,
                'tipo' => $tipo,
                'concepto' => $concepto,
                'importe' => $importe,
                'fecha' => $fecha,
                'archivo_id' => $comprobante === null ? null : $this->comprobantes->guardar($comprobante, 'gasto_caso', $uuid, $actorId),
                'created_by' => $actorId,
                'updated_by' => $actorId,
            ]);
        });
    }

    public function quitar(string $casoUuid, string $gastoUuid, Actor $actor): void
    {
        DB::transaction(function () use ($casoUuid, $gastoUuid, $actor): void {
            $caso = Caso::query()->where('uuid', $casoUuid)->firstOrFail();
            $gasto = GastoCaso::query()->where('caso_id', $caso->id)->where('uuid', $gastoUuid)->lockForUpdate()->firstOrFail();

            $this->actividad->registrar(new HechoDeActividad(
                accion: 'casos.gasto_quitado',
                descripcion: 'Quitó un gasto del vehículo',
                actor: $actor,
                entidad: 'caso',
                entidadUuid: $caso->uuid,
                detalle: ['rp' => $caso->rp, 'tipo' => $gasto->tipo->value, 'concepto' => $gasto->concepto, 'importe' => $gasto->importe, 'fecha' => $gasto->fecha->toDateString()],
            ));
            $gasto->delete();
        });
    }
}
