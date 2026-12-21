<?php

declare(strict_types=1);

namespace App\Modules\Tramites\Application\Services;

use App\Modules\Casos\Contracts\CasoBloqueos;
use App\Modules\Tramites\Domain\Models\PlanillaEnte;
use App\Modules\Tramites\Domain\Models\Tramite;
use App\Shared\Exceptions\ReglaDeNegocioException;

/** El trámite para modificarlo, bloqueado hasta el commit. El de un caso anulado queda como estaba. */
final readonly class TramiteBloqueado
{
    public function __construct(private CasoBloqueos $casos) {}

    public function porUuid(string $uuid): Tramite
    {
        $tramite = Tramite::query()->where('uuid', $uuid)->lockForUpdate()->firstOrFail();

        if ($this->casos->estaAnulado($tramite->caso_id)) {
            throw new ReglaDeNegocioException('caso_anulado', 'El caso está anulado: su trámite queda como estaba.');
        }

        return $tramite;
    }

    public function deLaPlanilla(string $planillaUuid): Tramite
    {
        return $this->porUuid(PlanillaEnte::query()->where('uuid', $planillaUuid)->with('tramite')->firstOrFail()->tramite->uuid);
    }
}
