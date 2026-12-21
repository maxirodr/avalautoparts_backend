<?php

declare(strict_types=1);

namespace App\Modules\Tramites\Application\Actions;

use App\Modules\Tramites\Application\Services\ConstanciaDelIngeniero;
use App\Modules\Tramites\Application\Services\TramiteBloqueado;
use App\Modules\Tramites\Domain\Models\Tramite;
use App\Shared\Auth\Actor;
use App\Shared\Exceptions\ReglaDeNegocioException;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * Emitir el anexo que el ingeniero firma y sella (§6.3), con las piezas que lo exigen. Queda quién lo emitió y cuándo;
 * se puede volver a emitir si cambió la lista. Se le manda por fuera, como hoy: el ingeniero no entra al sistema.
 */
final readonly class EmitAnexoIngenieroAction
{
    public function __construct(
        private TramiteBloqueado $tramites,
        private ConstanciaDelIngeniero $constancia,
    ) {}

    public function execute(string $tramiteUuid, Actor $actor): Tramite
    {
        return DB::transaction(function () use ($tramiteUuid, $actor): Tramite {
            $tramite = $this->tramites->porUuid($tramiteUuid);

            if (! $this->constancia->haceFalta($tramite)) {
                throw new ReglaDeNegocioException('sin_piezas_de_ingeniero', 'Ninguna de las piezas de la lista exige la constancia del ingeniero.');
            }

            $tramite->forceFill([
                'anexo_ingeniero_emitido_at' => CarbonImmutable::now(),
                'anexo_ingeniero_emitido_por' => $actor->userId(),
                'updated_by' => $actor->userId(),
            ])->save();

            return $tramite;
        });
    }
}
