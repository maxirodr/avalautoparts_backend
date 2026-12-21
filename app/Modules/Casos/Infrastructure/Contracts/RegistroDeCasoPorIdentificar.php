<?php

declare(strict_types=1);

namespace App\Modules\Casos\Infrastructure\Contracts;

use App\Modules\Casos\Contracts\RegistrarCasoPorIdentificar;
use App\Modules\Casos\Domain\Enums\CasoEstado;
use App\Modules\Casos\Domain\Enums\EstadoPago;
use App\Modules\Casos\Domain\Models\Caso;
use App\Modules\Casos\Domain\Models\CasoEstadoHistorial;
use App\Modules\Casos\Domain\Models\Vehiculo;
use App\Modules\Casos\Domain\ValueObjects\Dominio;
use Illuminate\Support\Facades\DB;

final class RegistroDeCasoPorIdentificar implements RegistrarCasoPorIdentificar
{
    public function registrar(string $uuid, ?string $dominio, ?string $comentario, ?int $registradoPor): int
    {
        return DB::transaction(static function () use ($uuid, $dominio, $comentario, $registradoPor): int {
            $caso = Caso::query()->createOrFirst(['uuid' => $uuid], [
                'estado' => CasoEstado::PorIdentificar,
                'estado_desde_at' => now(),
                'estado_pago' => EstadoPago::SeAdeuda,
                'comentario' => $comentario,
                'created_by' => $registradoPor,
                'updated_by' => $registradoPor,
            ]);

            if (! $caso->wasRecentlyCreated) {
                return $caso->id;
            }

            Vehiculo::query()->create([
                'caso_id' => $caso->id,
                'dominio' => Dominio::normalizar($dominio),
                'created_by' => $registradoPor,
                'updated_by' => $registradoPor,
            ]);
            CasoEstadoHistorial::query()->create([
                'caso_id' => $caso->id,
                'estado_desde' => null,
                'estado_hacia' => CasoEstado::PorIdentificar,
                'motivo' => $comentario === null ? null : mb_substr($comentario, 0, 500),
                'created_by' => $registradoPor,
            ]);

            return $caso->id;
        });
    }
}
