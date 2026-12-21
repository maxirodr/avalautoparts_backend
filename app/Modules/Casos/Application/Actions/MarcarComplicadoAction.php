<?php

declare(strict_types=1);

namespace App\Modules\Casos\Application\Actions;

use App\Modules\Casos\Domain\Models\Caso;
use App\Modules\Identidad\Contracts\HechoDeActividad;
use App\Modules\Identidad\Contracts\RegistradorDeActividad;
use App\Shared\Auth\Actor;
use App\Shared\Exceptions\ReglaDeNegocioException;
use Illuminate\Support\Facades\DB;

/** Caso Complicado (§5.2, §6.1): bloqueado y separado, nadie lo manda a desarmar hasta que se levante la marca. */
final readonly class MarcarComplicadoAction
{
    public function __construct(private RegistradorDeActividad $actividad) {}

    public function marcar(string $casoUuid, string $motivo, Actor $actor): void
    {
        DB::transaction(function () use ($casoUuid, $motivo, $actor): void {
            $caso = Caso::query()->where('uuid', $casoUuid)->lockForUpdate()->firstOrFail();

            if (! $caso->estado->esDeTrabajo()) {
                throw new ReglaDeNegocioException('caso_cerrado', 'El caso ya no está en curso.');
            }

            if ($caso->complicado) {
                return;
            }

            $caso->update([
                'complicado' => true, 'complicado_at' => now(), 'complicado_por' => $actor->userId(),
                'complicado_motivo' => $motivo, 'updated_by' => $actor->userId(),
            ]);
            $this->registrar('casos.complicado_marcado', 'Marcó un vehículo como caso complicado', $caso, $motivo, $actor);
        });
    }

    public function levantar(string $casoUuid, ?string $motivo, Actor $actor): void
    {
        DB::transaction(function () use ($casoUuid, $motivo, $actor): void {
            $caso = Caso::query()->where('uuid', $casoUuid)->lockForUpdate()->firstOrFail();

            if (! $caso->complicado) {
                return;
            }

            $caso->update([
                'complicado' => false, 'complicado_at' => null, 'complicado_por' => null,
                'complicado_motivo' => null, 'updated_by' => $actor->userId(),
            ]);
            $this->registrar('casos.complicado_levantado', 'Levantó la marca de caso complicado', $caso, $motivo, $actor);
        });
    }

    private function registrar(string $accion, string $descripcion, Caso $caso, ?string $motivo, Actor $actor): void
    {
        $this->actividad->registrar(new HechoDeActividad(
            accion: $accion,
            descripcion: $descripcion,
            actor: $actor,
            entidad: 'caso',
            entidadUuid: $caso->uuid,
            detalle: ['rp' => $caso->rp, 'motivo' => $motivo],
        ));
    }
}
