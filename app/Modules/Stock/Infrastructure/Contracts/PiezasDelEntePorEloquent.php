<?php

declare(strict_types=1);

namespace App\Modules\Stock\Infrastructure\Contracts;

use App\Modules\Stock\Application\Actions\AutorizarPiezaAction;
use App\Modules\Stock\Domain\Models\Pieza;
use App\Modules\Tramites\Contracts\PiezasDelEnte;

final readonly class PiezasDelEntePorEloquent implements PiezasDelEnte
{
    public function __construct(private AutorizarPiezaAction $autorizar) {}

    public function autorizar(int $casoId, int $piezaCatalogoId, ?int $piezaDeLaOblea, bool $tramiteFinalizado, ?int $actorId): int
    {
        return $this->autorizar->execute($casoId, $piezaCatalogoId, $piezaDeLaOblea, $tramiteFinalizado, $actorId)->id;
    }

    public function delVehiculo(int $casoId, array $piezaIds): array
    {
        return $piezaIds === [] ? [] : Pieza::query()->where('caso_id', $casoId)->whereKey($piezaIds)
            ->pluck('pieza_catalogo_id', 'id')->map(static fn (mixed $id): int => (int) $id)->all();
    }
}
