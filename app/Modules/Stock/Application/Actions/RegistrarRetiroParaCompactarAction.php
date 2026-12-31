<?php

declare(strict_types=1);

namespace App\Modules\Stock\Application\Actions;

use App\Modules\Predio\Contracts\RetiroDeVehiculos;
use App\Modules\Stock\Application\Services\HistorialDePieza;
use App\Modules\Stock\Domain\Enums\EstadoCompactacion;
use App\Modules\Stock\Domain\Enums\EstadoEstructura;
use App\Modules\Stock\Domain\Enums\MaquinaPieza;
use App\Modules\Stock\Domain\Enums\SituacionPieza;
use App\Modules\Stock\Domain\Models\Compactacion;
use App\Modules\Stock\Domain\Models\EstructuraVehiculo;
use App\Modules\Stock\Domain\Models\Pieza;
use App\Modules\Stock\Events\PiezaMovida;
use App\Modules\Stock\Events\VehiculoRetiradoParaCompactar;
use App\Shared\Exceptions\ReglaDeNegocioException;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Registra que se llevaron el vehículo a compactar (§6.4 «recién ahí el lugar queda libre»; §6.1): cierra su ubicación
 * —es lo único que libera la zona y el sector—, y lo que seguía puesto se va con él: esas piezas quedan compactadas, sin
 * ningún registro pieza por pieza de lo destruido. Del vehículo partido se retira la parte marcada (D-307). Repetirlo
 * no cambia nada.
 */
final readonly class RegistrarRetiroParaCompactarAction
{
    public const string REFERENCIA = 'compactacion';

    public function __construct(
        private RetiroDeVehiculos $retiros,
        private HistorialDePieza $historial,
    ) {}

    /** @return array{0: Compactacion, 1: string|null} la compactación y el lugar que quedó libre */
    public function execute(Compactacion $compactacion, int $actorId): array
    {
        return DB::transaction(function () use ($compactacion, $actorId): array {
            $compactacion = Compactacion::query()->whereKey($compactacion->id)->lockForUpdate()->sole();
            if ($compactacion->estado === EstadoCompactacion::Retirada) {
                return [$compactacion, null];
            }
            if ($compactacion->estado !== EstadoCompactacion::Marcada) {
                throw new ReglaDeNegocioException('vehiculo_sin_marcar', 'Ese vehículo no está listo para compactar: primero hay que marcarlo, y si tiene algo pendiente lo tiene que autorizar un superior.');
            }

            $lugar = $this->retiros->retirar($compactacion->caso_id, $compactacion->estructura_id, $actorId);
            $puestas = $this->compactarLoPuesto($compactacion, $actorId);
            if ($compactacion->estructura_id !== null) {
                EstructuraVehiculo::query()->whereKey($compactacion->estructura_id)->update(['estado' => EstadoEstructura::Compactada, 'updated_by' => $actorId]);
            }
            $compactacion->forceFill([
                'estado' => EstadoCompactacion::Retirada,
                'retirado_at' => CarbonImmutable::now(),
                'retirado_por' => $actorId,
                'updated_by' => $actorId,
            ])->save();

            // Primero el retiro —Órdenes cierra lo que quedaba pedido— y después cada pieza, para el mostrador.
            event(new VehiculoRetiradoParaCompactar($compactacion->id, $compactacion->uuid, $compactacion->caso_id, $compactacion->estructura_id, array_values($puestas->pluck('id')->all()), $actorId));
            $puestas->each(static fn (Pieza $pieza) => event(new PiezaMovida($pieza->id, $pieza->caso_id)));

            return [$compactacion, $lugar];
        });
    }

    /** @return Collection<int, Pieza> las piezas que se fueron puestas */
    private function compactarLoPuesto(Compactacion $compactacion, int $actorId): Collection
    {
        $puestas = Pieza::query()->where('caso_id', $compactacion->caso_id)->where('situacion', SituacionPieza::Puesta)
            ->when($compactacion->estructura_id !== null, fn ($q) => $q->where('estructura_id', $compactacion->estructura_id))
            ->lockForUpdate()->get();

        foreach ($puestas as $pieza) {
            $pieza->forceFill(['situacion' => SituacionPieza::Compactada, 'estructura_id' => null, 'updated_by' => $actorId])->save();
            $this->historial->anotar($pieza, MaquinaPieza::Situacion, SituacionPieza::Puesta->value, SituacionPieza::Compactada->value,
                $actorId, 'Se compactó con el vehículo', self::REFERENCIA, $compactacion->uuid);
        }

        return $puestas;
    }
}
