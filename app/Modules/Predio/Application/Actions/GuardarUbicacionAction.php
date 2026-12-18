<?php

declare(strict_types=1);

namespace App\Modules\Predio\Application\Actions;

use App\Modules\Predio\Application\Data\UbicacionData;
use App\Modules\Predio\Contracts\FuncionUbicacion;
use App\Modules\Predio\Domain\Models\Ubicacion;
use App\Shared\Auth\Actor;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * Las ubicaciones y sus funciones (§6.4: "las funciones de cada ubicación son editables… el sistema acompaña
 * ese cambio sin rehacerse"). Un depósito de terceros en otra provincia es una ubicación más.
 * Cambiar las funciones es reemplazar filas de configuración (`ubicaciones_funciones`).
 */
final class GuardarUbicacionAction
{
    public function crear(UbicacionData $data, Actor $actor): Ubicacion
    {
        return DB::transaction(function () use ($data, $actor): Ubicacion {
            $ubicacion = Ubicacion::query()->create([
                'nombre' => trim($data->nombre),
                'tipo' => $data->tipo,
                'direccion' => $data->direccion,
                'activo' => $data->activo,
                'orden' => $data->orden ?? ((int) Ubicacion::query()->max('orden') + 1),
                'created_by' => $actor->userId(),
                'updated_by' => $actor->userId(),
            ]);
            $this->guardarFunciones($ubicacion, $data->funciones, $actor);

            return $ubicacion;
        });
    }

    public function editar(Ubicacion $ubicacion, UbicacionData $data, Actor $actor): Ubicacion
    {
        return DB::transaction(function () use ($ubicacion, $data, $actor): Ubicacion {
            $ubicacion->forceFill([
                'nombre' => trim($data->nombre),
                'tipo' => $data->tipo,
                'direccion' => $data->direccion,
                'activo' => $data->activo,
                'orden' => $data->orden ?? $ubicacion->orden,
                'updated_by' => $actor->userId(),
            ])->save();
            $this->guardarFunciones($ubicacion, $data->funciones, $actor);

            return $ubicacion;
        });
    }

    /** @param  list<FuncionUbicacion>  $funciones */
    private function guardarFunciones(Ubicacion $ubicacion, array $funciones, Actor $actor): void
    {
        $nuevas = array_values(array_unique(array_map(fn (FuncionUbicacion $f): string => $f->value, $funciones)));
        $tabla = DB::table('ubicaciones_funciones')->where('ubicacion_id', $ubicacion->id);

        (clone $tabla)->whereNotIn('funcion', $nuevas)->delete();
        $existentes = (clone $tabla)->pluck('funcion')->all();

        $ahora = CarbonImmutable::now();
        foreach (array_diff($nuevas, $existentes) as $funcion) {
            DB::table('ubicaciones_funciones')->insert([
                'ubicacion_id' => $ubicacion->id,
                'funcion' => $funcion,
                'created_at' => $ahora,
                'created_by' => $actor->userId(),
            ]);
        }
    }
}
