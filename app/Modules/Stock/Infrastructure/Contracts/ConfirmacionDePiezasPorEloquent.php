<?php

declare(strict_types=1);

namespace App\Modules\Stock\Infrastructure\Contracts;

use App\Modules\Stock\Application\Actions\ConfirmarPiezasAction;
use App\Modules\Stock\Application\Data\RevisionDePieza;
use App\Modules\Stock\Contracts\ConfirmacionDePiezas;
use App\Modules\Stock\Domain\Enums\ConfirmacionPieza;
use App\Modules\Stock\Domain\Models\Pieza;

final readonly class ConfirmacionDePiezasPorEloquent implements ConfirmacionDePiezas
{
    public function __construct(private ConfirmarPiezasAction $confirmar) {}

    public function confirmarAlVerla(string $piezaUuid, ?int $actorId): bool
    {
        $pieza = Pieza::query()->where('uuid', $piezaUuid)->firstOrFail();

        return $this->confirmar->execute((int) $pieza->caso_id, [new RevisionDePieza($pieza->uuid, ConfirmacionPieza::Confirmada)], $actorId) > 0;
    }
}
