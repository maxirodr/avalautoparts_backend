<?php

declare(strict_types=1);

namespace App\Modules\Ordenes\Infrastructure\Listeners;

use App\Modules\Ordenes\Application\Services\HistoriaDeLaOrden;
use App\Modules\Ordenes\Domain\Enums\EstadoOrden;
use App\Modules\Ordenes\Domain\Enums\MotivoRechazo;
use App\Modules\Ordenes\Domain\Models\OrdenDesarme;
use App\Modules\Ordenes\Domain\Models\RechazoOrden;
use App\Modules\Ordenes\Events\OrdenRechazada;
use App\Modules\Stock\Events\VehiculoRetiradoParaCompactar;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * Se llevaron el vehículo a compactar con piezas pedidas todavía puestas (lo autorizó un superior, §6.4): esas órdenes
 * ya no se pueden cumplir. Se cierran como rechazadas con su motivo, para que el vendedor se entere, y sin corregir el
 * stock: la pieza ya figura compactada. Repetirlo no cambia nada.
 */
final readonly class CerrarOrdenesDelCompactado
{
    public const string MOTIVO = 'El vehículo se compactó con la pieza todavía puesta';

    public function __construct(private HistoriaDeLaOrden $historia) {}

    public function handle(VehiculoRetiradoParaCompactar $evento): void
    {
        if ($evento->piezaIds === []) {
            return;
        }

        DB::transaction(function () use ($evento): void {
            $ordenes = OrdenDesarme::query()->whereIn('pieza_id', $evento->piezaIds)->whereIn('estado', EstadoOrden::abiertas())
                ->orderBy('id')->lockForUpdate()->get();

            foreach ($ordenes as $orden) {
                $this->historia->pasar($orden, EstadoOrden::Rechazada, $evento->actorId, ['rechazada_at' => CarbonImmutable::now()], self::MOTIVO);
                RechazoOrden::query()->create([
                    'orden_id' => $orden->id,
                    'motivo' => MotivoRechazo::Otro,
                    'comentario' => self::MOTIVO.', con la autorización de un superior.',
                    'corrige_stock' => false,
                    'created_at' => CarbonImmutable::now(),
                    'created_by' => $evento->actorId,
                ]);
                event(new OrdenRechazada($orden->id, $orden->uuid, $orden->caso_id, $orden->pieza_id, $orden->ubicacion_id, $evento->actorId));
            }
        });
    }
}
