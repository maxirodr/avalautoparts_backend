<?php

declare(strict_types=1);

namespace App\Modules\Casos\Application\Actions;

use App\Modules\Casos\Application\Data\FichaCasoData;
use App\Modules\Casos\Application\Services\CambioDeEstadoCaso;
use App\Modules\Casos\Application\Services\FichaDelCaso;
use App\Modules\Casos\Application\Services\RpDelCaso;
use App\Modules\Casos\Domain\Enums\CasoEstado;
use App\Modules\Casos\Domain\Models\Caso;
use App\Shared\Auth\Actor;
use App\Shared\Exceptions\ReglaDeNegocioException;
use Illuminate\Support\Facades\DB;

/**
 * Administración completa el alta de un vehículo que llegó "por identificar" (§6.2): recién ahí se le asigna el RP
 * (D-033). El caso conserva lo que registró el receptor.
 */
final readonly class CompletePorIdentificarAction
{
    public function __construct(
        private FichaDelCaso $ficha,
        private RpDelCaso $rp,
        private CambioDeEstadoCaso $estados,
    ) {}

    public function execute(string $casoUuid, FichaCasoData $data, Actor $actor): Caso
    {
        return DB::transaction(function () use ($casoUuid, $data, $actor): Caso {
            $caso = Caso::query()->where('uuid', $casoUuid)->lockForUpdate()->firstOrFail();

            if ($caso->estado !== CasoEstado::PorIdentificar || $caso->rp !== null) {
                throw new ReglaDeNegocioException('caso_ya_identificado', "Este vehículo ya tiene su alta completa con el RP {$caso->rp}.");
            }

            $caso->rp = $this->rp->siguiente();
            $caso->fecha_alta = RpDelCaso::hoy();
            $caso->tipo_caso = $data->tipoCaso;
            $this->ficha->aplicar($caso, $data, $actor->userId(), conPiezas: true);
            $this->estados->aplicar($caso, CasoEstado::Activo, $actor->userId(), 'Alta completada por administración');
            $this->rp->registrado($caso, $data, $actor->userId());

            return $caso;
        });
    }
}
