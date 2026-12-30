<?php

declare(strict_types=1);

namespace App\Modules\Tramites\Application\Actions;

use App\Modules\Tramites\Application\Services\FinDelTramite;
use App\Modules\Tramites\Application\Services\TramiteBloqueado;
use App\Modules\Tramites\Domain\Models\Tramite;
use App\Shared\Auth\Actor;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * La fecha de fin de trámite que publica el ente (§6.3): desde ahí corren los 365 días. El plazo con que se calculó
 * queda anotado: cambiarlo después no mueve los vencimientos que ya estaban.
 */
final readonly class SetFechaFinTramiteAction
{
    public function __construct(
        private TramiteBloqueado $tramites,
        private FinDelTramite $fin,
    ) {}

    public function execute(string $tramiteUuid, CarbonImmutable $fecha, Actor $actor): Tramite
    {
        return DB::transaction(function () use ($tramiteUuid, $fecha, $actor): Tramite {
            $tramite = $this->tramites->porUuid($tramiteUuid);

            if ($tramite->fecha_fin_tramite?->toDateString() === $fecha->toDateString()) {
                return $tramite;
            }

            $tramite->forceFill([...$this->fin->columnas($fecha), 'updated_by' => $actor->userId()])->save();

            return $tramite;
        });
    }
}
