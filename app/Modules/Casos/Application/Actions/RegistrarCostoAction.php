<?php

declare(strict_types=1);

namespace App\Modules\Casos\Application\Actions;

use App\Modules\Casos\Application\Data\CostoData;
use App\Modules\Casos\Application\Services\CotizacionDelPago;
use App\Modules\Casos\Application\Services\PagoDelCaso;
use App\Modules\Casos\Domain\Models\Caso;
use App\Modules\Casos\Domain\Models\CotizacionDolar;
use App\Modules\Casos\Domain\Rules\CostoEnPesos;
use App\Shared\Exceptions\ReglaDeNegocioException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/** El costo de la unidad y su estado de pago (§6.1). En dólares, con la cotización del día del pago. */
final readonly class RegistrarCostoAction
{
    public function __construct(
        private CotizacionDelPago $cotizaciones,
        private PagoDelCaso $pago,
    ) {}

    public function execute(string $casoUuid, CostoData $datos, int $actorId): void
    {
        $actual = Caso::query()->where('uuid', $casoUuid)->firstOrFail();
        $cotizacion = null;

        if ($datos->costoUsd !== null && $datos->fechaPago !== null && $datos->cotizacionManual === null && ! $this->conserva($actual, $datos)) {
            // La consulta a la fuente va antes de abrir la transacción.
            $cotizacion = $this->cotizaciones->del($datos->fechaPago);
        }

        DB::transaction(function () use ($actual, $datos, $cotizacion, $actorId): void {
            $caso = Caso::query()->whereKey($actual->id)->lockForUpdate()->firstOrFail();

            if ($caso->rp === null) {
                throw new ReglaDeNegocioException('caso_sin_rp', 'Primero completá el alta del vehículo por identificar.');
            }

            $conserva = $this->conserva($caso, $datos);
            $caso->costo_usd = $datos->costoUsd;
            $caso->fecha_pago_unidad = $datos->fechaPago === null ? null : Carbon::instance($datos->fechaPago);
            $caso->updated_by = $actorId;

            if ($datos->costoUsd === null) {
                $caso->costo = $datos->costo;
                $caso->cotizacion_id = null;
                $caso->cotizacion_origen = null;
            } elseif ($datos->cotizacionManual !== null && $datos->fechaPago !== null) {
                self::cotizar($caso, $this->cotizaciones->manual($datos->fechaPago, $datos->cotizacionManual, $actorId));
                $this->recalcularLosDeEseDia($caso);
            } elseif ($conserva) {
                $guardada = CotizacionDolar::query()->findOrFail($caso->cotizacion_id);
                self::cotizar($caso, [$guardada, (string) $caso->cotizacion_origen]);
            } else {
                self::cotizar($caso, $cotizacion);
            }

            $caso->save();
            $this->pago->pasarA($caso, $datos->estadoPago, $datos->fechaPago, $actorId);
        });
    }

    /** Lo que quedó pendiente de cotización, cuando la fuente vuelve a responder. */
    public function cotizarPendiente(Caso $pendiente): bool
    {
        if ($pendiente->fecha_pago_unidad === null) {
            return false;
        }

        $cotizacion = $this->cotizaciones->del($pendiente->fecha_pago_unidad->toImmutable());

        if ($cotizacion === null) {
            return false;
        }

        return DB::transaction(static function () use ($pendiente, $cotizacion): bool {
            $caso = Caso::query()->whereKey($pendiente->id)->whereNull('cotizacion_id')->whereNotNull('costo_usd')
                ->where('fecha_pago_unidad', $pendiente->fecha_pago_unidad)->lockForUpdate()->first();

            if ($caso === null) {
                return false;
            }

            self::cotizar($caso, $cotizacion);

            return $caso->save();
        });
    }

    /** Con la misma fecha de pago la cotización que ya tenía no cambia (tampoco la cargada a mano). */
    private function conserva(Caso $caso, CostoData $datos): bool
    {
        return $caso->cotizacion_id !== null && $datos->cotizacionManual === null && $datos->costoUsd !== null
            && $datos->fechaPago?->toDateString() === $caso->fecha_pago_unidad?->toDateString();
    }

    /** @param  array{CotizacionDolar, string}|null  $cotizacion  null = "cotización pendiente": sin costo en pesos */
    private static function cotizar(Caso $caso, ?array $cotizacion): void
    {
        /** @var numeric-string $promedio */
        $promedio = $cotizacion === null ? '0' : $cotizacion[0]->promedio;

        $caso->cotizacion_id = $cotizacion === null ? null : $cotizacion[0]->id;
        $caso->cotizacion_origen = $cotizacion === null ? null : $cotizacion[1];
        $caso->costo = $cotizacion === null || $caso->costo_usd === null ? null : CostoEnPesos::de($caso->costo_usd, $promedio);
    }

    /** La cotización manual es una por día: al corregirla, los demás vehículos pagados ese día toman el valor nuevo. */
    private function recalcularLosDeEseDia(Caso $caso): void
    {
        $cotizacion = CotizacionDolar::query()->findOrFail($caso->cotizacion_id);

        foreach (Caso::query()->where('cotizacion_id', $cotizacion->id)->whereKeyNot($caso->id)->lockForUpdate()->get() as $otro) {
            self::cotizar($otro, [$cotizacion, CotizacionDelPago::MANUAL]);
            $otro->save();
        }
    }
}
