<?php

declare(strict_types=1);

namespace App\Modules\Tramites\Infrastructure\Contracts;

use App\Modules\Tramites\Application\Services\MovimientosDeObleas;
use App\Modules\Tramites\Contracts\ObleaDePieza;
use App\Modules\Tramites\Contracts\ObleasDePiezas;
use App\Modules\Tramites\Contracts\PegadoDeObleas;
use App\Modules\Tramites\Domain\Models\Oblea;
use App\Shared\Exceptions\ReglaDeNegocioException;
use App\Shared\Obleas\NumeroOblea;
use App\Shared\Obleas\ObleaNoEncontradaEnCodigo;
use Illuminate\Support\Facades\DB;

final readonly class PegadoDeObleasPorEloquent implements PegadoDeObleas
{
    public function __construct(
        private MovimientosDeObleas $movimientos,
        private ObleasDePiezas $obleas,
    ) {}

    public function pegar(int $piezaId, string $codigo, string $uuid, int $actorId): ObleaDePieza
    {
        $leida = $this->leer($codigo);

        DB::transaction(function () use ($piezaId, $leida, $uuid, $actorId): void {
            $oblea = $this->deLaPieza($piezaId);
            if ($oblea->numero_sin_ceros !== $leida->identidad()) {
                throw new ReglaDeNegocioException('oblea_no_es_de_la_pieza',
                    "Esa oblea no es la que el ente le asignó a esta pieza: la suya es la {$oblea->numero}. No se pega.");
            }

            $this->movimientos->pegar($oblea, $leida, $uuid, $actorId, $this->obleas->deLaPieza($piezaId)->sePuedePegar ?? false);
        });

        return $this->obleas->deLaPieza($piezaId) ?? throw new ReglaDeNegocioException('pieza_sin_oblea', 'Esta pieza todavía no tiene oblea asignada por el ente.');
    }

    public function perdida(int $piezaId, string $motivo, int $actorId): void
    {
        DB::transaction(fn () => $this->movimientos->marcarPerdida($this->deLaPieza($piezaId), $motivo, $actorId));
    }

    private function deLaPieza(int $piezaId): Oblea
    {
        return Oblea::query()->where('pieza_vigente_id', $piezaId)->lockForUpdate()->first()
            ?? throw new ReglaDeNegocioException('pieza_sin_oblea', 'Esta pieza todavía no tiene oblea asignada por el ente.');
    }

    private function leer(string $codigo): NumeroOblea
    {
        try {
            return NumeroOblea::desdeCodigoEscaneado($codigo);
        } catch (ObleaNoEncontradaEnCodigo) {
            throw new ReglaDeNegocioException('oblea_ilegible', 'No se pudo leer el número de la oblea. Probá de nuevo o tipealo como está impreso.');
        }
    }
}
