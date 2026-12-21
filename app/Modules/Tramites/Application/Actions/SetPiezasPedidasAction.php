<?php

declare(strict_types=1);

namespace App\Modules\Tramites\Application\Actions;

use App\Modules\Tramites\Domain\Models\PiezaCatalogo;
use App\Modules\Tramites\Domain\Models\PiezaCatalogoVigencia;
use App\Shared\Auth\Actor;
use App\Shared\Calendario\CalendarioHabil;
use App\Shared\Exceptions\ReglaDeNegocioException;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * Aval activa o desactiva, con fecha, qué piezas del catálogo pide (§6.3). Rige de ahí en adelante: no toca las listas
 * ya armadas ni el stock. Un cambio que todavía no empezó se puede cambiar o deshacer; lo que ya rigió, no.
 */
final readonly class SetPiezasPedidasAction
{
    /**
     * @param  list<string>  $piezaUuids
     * @return int cuántas cambiaron
     */
    public function execute(array $piezaUuids, bool $pedida, ?CarbonImmutable $desde, Actor $actor): int
    {
        $hoy = CarbonImmutable::now(CalendarioHabil::ZONA_HORARIA)->toDateString();
        $dia = $desde?->toDateString() ?? $hoy;
        if ($dia < $hoy) {
            throw new ReglaDeNegocioException('vigencia_pasada', 'El cambio rige de hoy en adelante: elegí una fecha que no haya pasado.');
        }

        return DB::transaction(function () use ($piezaUuids, $pedida, $dia, $hoy, $actor): int {
            $piezas = PiezaCatalogo::query()->whereIn('uuid', $piezaUuids)->orderBy('id')->lockForUpdate()->get();
            if ($piezas->count() !== count(array_unique($piezaUuids))) {
                throw new ReglaDeNegocioException('pieza_inexistente', 'Alguna de las piezas no está en el catálogo.');
            }

            return $piezas->filter(fn (PiezaCatalogo $p): bool => $this->una($p, $pedida, $dia, $hoy, $actor->userId()))->count();
        });
    }

    private function una(PiezaCatalogo $pieza, bool $pedida, string $dia, string $hoy, int $actorId): bool
    {
        $programadas = PiezaCatalogoVigencia::query()->where('pieza_catalogo_id', $pieza->id)->where('desde', '>', $hoy)->delete();
        $actual = PiezaCatalogoVigencia::query()->where('pieza_catalogo_id', $pieza->id)->latest('desde')->first();
        if ($programadas > 0) {
            $actual?->update(['hasta' => null, 'updated_by' => $actorId]);
        }

        if (($actual === null ? $pieza->activo : $actual->pedida) === $pedida) {
            return $programadas > 0;
        }

        if ($actual?->desde->toDateString() === $dia) {
            $actual->update(['pedida' => $pedida, 'updated_by' => $actorId]);
        } else {
            $actual?->update(['hasta' => $dia, 'updated_by' => $actorId]);
            PiezaCatalogoVigencia::query()->create([
                'pieza_catalogo_id' => $pieza->id, 'pedida' => $pedida, 'desde' => $dia, 'created_by' => $actorId, 'updated_by' => $actorId,
            ]);
        }

        if ($dia === $hoy) {
            $pieza->forceFill(['activo' => $pedida, 'updated_by' => $actorId])->save();
        }

        return true;
    }
}
