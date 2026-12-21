<?php

declare(strict_types=1);

namespace App\Modules\Casos\Infrastructure\Contracts;

use App\Modules\Casos\Application\Services\CambioDeEstadoCaso;
use App\Modules\Casos\Contracts\CircuitoDel08;
use App\Modules\Casos\Domain\Enums\CasoEstado;
use App\Modules\Casos\Domain\Enums\TipoCaso;
use App\Modules\Casos\Domain\Models\Caso;
use App\Modules\Casos\Events\CasoVolvioALaBaja;
use App\Shared\Exceptions\ReglaDeNegocioException;
use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Support\Facades\DB;

final readonly class CircuitoDel08EnCasos implements CircuitoDel08
{
    public function __construct(
        private CambioDeEstadoCaso $estados,
        private CasosPorEloquent $casos,
        private Dispatcher $eventos,
    ) {}

    public function cerrar(int $casoId, string $motivo, ?int $actorId): void
    {
        DB::transaction(function () use ($casoId, $motivo, $actorId): void {
            $caso = $this->elDel08($casoId);

            if ($caso->estado === CasoEstado::Historico) {
                return;
            }

            $caso->historico_at = now();
            $this->estados->aplicar($caso, CasoEstado::Historico, $actorId, $motivo);
        });
    }

    public function volverALaBaja(int $casoId, int $actorId): void
    {
        DB::transaction(function () use ($casoId, $actorId): void {
            $caso = $this->elDel08($casoId);

            if ($caso->vuelto_a_baja_at !== null) {
                return;
            }

            if (! $caso->estado->esDeTrabajo()) {
                throw new ReglaDeNegocioException('caso_cerrado', 'El caso ya no está en curso.');
            }

            $caso->update(['vuelto_a_baja_at' => now(), 'updated_by' => $actorId]);
            $this->eventos->dispatch(new CasoVolvioALaBaja($caso->id, $caso->uuid, $actorId));
        });
    }

    public function resumenes(array $casoIds): array
    {
        return $this->casos->porIds($casoIds);
    }

    private function elDel08(int $casoId): Caso
    {
        return Caso::query()->whereKey($casoId)->where('tipo_caso', TipoCaso::Formulario08->value)->lockForUpdate()->firstOrFail();
    }
}
