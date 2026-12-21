<?php

declare(strict_types=1);

namespace App\Modules\Tramites\Application\Actions;

use App\Modules\Tramites\Application\Data\PapelSubido;
use App\Modules\Tramites\Application\Services\MovimientosDeObleas;
use App\Modules\Tramites\Application\Services\PapelesDeObleas;
use App\Modules\Tramites\Domain\Models\Oblea;
use App\Shared\Auth\Actor;
use Illuminate\Support\Facades\DB;

/**
 * Una oblea que se perdió o se dañó (§6.3). Antes de asignarla sale del stock, y después se le adjunta la denuncia.
 * Ya asignada sigue siendo de su pieza: solo queda dicho que se perdió. En ningún caso se reemplaza ni se duplica.
 */
final readonly class DiscardObleaAction
{
    public function __construct(
        private MovimientosDeObleas $obleas,
        private PapelesDeObleas $papeles,
    ) {}

    public function perdida(string $uuid, string $motivo, Actor $actor): Oblea
    {
        return DB::transaction(function () use ($uuid, $motivo, $actor): Oblea {
            $oblea = $this->bloqueada($uuid);
            $oblea->pieza_id === null
                ? $this->obleas->darDeBaja($oblea, $motivo, $actor->userId())
                : $this->obleas->marcarPerdida($oblea, $motivo, $actor->userId());

            return $oblea;
        });
    }

    public function denunciar(string $uuid, PapelSubido $denuncia, Actor $actor): Oblea
    {
        return DB::transaction(function () use ($uuid, $denuncia, $actor): Oblea {
            $oblea = $this->bloqueada($uuid);
            $archivoId = $this->papeles->guardar($denuncia, 'denuncia_oblea', 'oblea', $oblea->uuid, $actor->userId());
            $this->obleas->denunciar($oblea, $archivoId, $actor->userId());

            return $oblea;
        });
    }

    private function bloqueada(string $uuid): Oblea
    {
        return Oblea::query()->where('uuid', $uuid)->lockForUpdate()->firstOrFail();
    }
}
