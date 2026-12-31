<?php

declare(strict_types=1);

namespace App\Modules\Stock\Application\Actions;

use App\Modules\Stock\Application\Services\HistorialDePieza;
use App\Modules\Stock\Domain\Enums\MaquinaPieza;
use App\Modules\Stock\Domain\Enums\SituacionPieza;
use App\Modules\Stock\Domain\Models\Pieza;
use App\Modules\Tramites\Contracts\ObleaDePieza;
use App\Modules\Tramites\Contracts\ObleasDePiezas;
use App\Modules\Tramites\Contracts\PegadoDeObleas;
use App\Shared\Exceptions\ReglaDeNegocioException;
use Illuminate\Support\Facades\DB;

/**
 * En el depósito se le pega a la pieza la oblea que el ente le asignó, cuando el trámite lo habilita (§6.4): en la baja
 * física, el juego que vuelve con la aprobación; en el IPV, la del stock propio. Si la que se leyó no es la suya, el
 * sistema no la toma (§6.3, D-143): la oblea nunca pasa a otra pieza.
 */
final readonly class PegarObleaAction
{
    public function __construct(
        private PegadoDeObleas $pegado,
        private ObleasDePiezas $obleas,
        private HistorialDePieza $historial,
    ) {}

    public function execute(Pieza $pieza, string $codigo, string $uuid, int $actorId): ObleaDePieza
    {
        if ($pieza->situacion === SituacionPieza::Puesta) {
            throw new ReglaDeNegocioException('pieza_en_el_vehiculo', 'La oblea se pega en el depósito, cuando la pieza ya salió del vehículo.');
        }

        return DB::transaction(function () use ($pieza, $codigo, $uuid, $actorId): ObleaDePieza {
            Pieza::query()->whereKey($pieza->id)->lockForUpdate()->sole();
            $antes = $this->obleas->deLaPieza($pieza->id);
            $despues = $this->pegado->pegar($pieza->id, $codigo, $uuid, $actorId);

            if ($antes !== null && ! $antes->pegada && $despues->pegada) {
                $this->historial->anotar($pieza, MaquinaPieza::Oblea, null, 'pegada', $actorId, "Se le pegó la oblea {$despues->numero}");
            }

            return $despues;
        });
    }
}
