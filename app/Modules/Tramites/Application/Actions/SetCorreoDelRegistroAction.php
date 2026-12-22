<?php

declare(strict_types=1);

namespace App\Modules\Tramites\Application\Actions;

use App\Modules\Tramites\Application\Services\TramiteBloqueado;
use App\Modules\Tramites\Domain\Models\Tramite;
use App\Shared\Auth\Actor;
use Illuminate\Support\Facades\DB;

/** La casilla del registro que tiene este trámite: ahí va el reiterativo (§6.3). Los que ya salieron conservan la suya. */
final readonly class SetCorreoDelRegistroAction
{
    public function __construct(private TramiteBloqueado $tramites) {}

    public function execute(string $tramiteUuid, ?string $correo, Actor $actor): Tramite
    {
        return DB::transaction(function () use ($tramiteUuid, $correo, $actor): Tramite {
            $tramite = $this->tramites->porUuid($tramiteUuid);
            $tramite->update(['correo_registro' => $correo, 'updated_by' => $actor->userId()]);

            return $tramite;
        });
    }
}
