<?php

declare(strict_types=1);

namespace App\Modules\Stock\Infrastructure\Contracts;

use App\Modules\Stock\Application\Actions\CargarSugeridasDelArranqueAction;
use App\Modules\Stock\Application\Actions\RegisterPiezaMigradaAction;
use App\Modules\Stock\Contracts\PiezaMigrada;
use App\Modules\Stock\Contracts\RegistroPiezasMigradas;

final readonly class PiezasMigradasPorEloquent implements RegistroPiezasMigradas
{
    public function __construct(
        private RegisterPiezaMigradaAction $registrar,
        private CargarSugeridasDelArranqueAction $sugeridas,
    ) {}

    public function registrar(PiezaMigrada $pieza, ?int $actorId): int
    {
        return $this->registrar->execute($pieza, $actorId)->id;
    }

    public function cargarSugeridas(int $casoId, ?int $actorId): int
    {
        return $this->sugeridas->execute($casoId, $actorId);
    }
}
