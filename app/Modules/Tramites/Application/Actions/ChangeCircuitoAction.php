<?php

declare(strict_types=1);

namespace App\Modules\Tramites\Application\Actions;

use App\Modules\Tramites\Application\Services\TramiteBloqueado;
use App\Modules\Tramites\Domain\Enums\CircuitoBaja;
use App\Modules\Tramites\Domain\Enums\TramiteEstado;
use App\Modules\Tramites\Domain\Models\Tramite;
use App\Shared\Auth\Actor;
use App\Shared\Exceptions\ReglaDeNegocioException;
use Illuminate\Support\Facades\DB;

/** Administración elige el circuito caso por caso, según cómo responde el ente (§6.3). Solo antes de presentarlo. */
final readonly class ChangeCircuitoAction
{
    public function __construct(private TramiteBloqueado $tramites) {}

    public function execute(string $tramiteUuid, CircuitoBaja $circuito, Actor $actor): Tramite
    {
        return DB::transaction(function () use ($tramiteUuid, $circuito, $actor): Tramite {
            $tramite = $this->tramites->porUuid($tramiteUuid);

            if ($tramite->circuito === $circuito) {
                return $tramite;
            }

            if ($tramite->estado !== TramiteEstado::Armando) {
                throw new ReglaDeNegocioException('tramite_ya_presentado', 'El trámite ya se presentó: el circuito no se puede cambiar.');
            }

            $tramite->forceFill(['circuito' => $circuito, 'updated_by' => $actor->userId()])->save();

            return $tramite;
        });
    }
}
