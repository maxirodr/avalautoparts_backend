<?php

declare(strict_types=1);

namespace App\Modules\Stock\Application\Actions;

use App\Modules\Stock\Application\Services\HistorialDePieza;
use App\Modules\Stock\Domain\Enums\MaquinaPieza;
use App\Modules\Stock\Domain\Models\Pieza;
use App\Modules\Tramites\Contracts\ObleasDePiezas;
use App\Modules\Tramites\Contracts\PegadoDeObleas;
use App\Shared\Exceptions\ReglaDeNegocioException;

/**
 * Las políticas de oblea en el depósito (§6.3). La oblea es siempre de la pieza a la que el ente se la asignó: si se
 * perdió, la pieza queda solo para venta directa; si se pegó en otra pieza, se corrige físicamente en la pieza (D-143)
 * y en el sistema queda anotado, sin mover la oblea.
 */
final readonly class ObleaDePiezaEnDepositoAction
{
    public function __construct(
        private PegadoDeObleas $pegado,
        private ObleasDePiezas $obleas,
        private HistorialDePieza $historial,
    ) {}

    public function perdida(Pieza $pieza, string $motivo, int $actorId): void
    {
        $this->pegado->perdida($pieza->id, $motivo, $actorId);
    }

    public function corregida(Pieza $pieza, string $motivo, int $actorId): void
    {
        $oblea = $this->obleas->deLaPieza($pieza->id);
        if ($oblea === null || ! $oblea->pegada) {
            throw new ReglaDeNegocioException('oblea_sin_pegar', 'La oblea de esta pieza todavía no se pegó: no hay nada que corregir.');
        }

        $this->historial->anotar($pieza, MaquinaPieza::Oblea, 'pegada', 'corregida', $actorId,
            mb_substr("La oblea {$oblea->numero} estaba pegada en otra pieza y se corrigió en la pieza: {$motivo}", 0, 255));
    }
}
