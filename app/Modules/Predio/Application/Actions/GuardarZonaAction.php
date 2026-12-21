<?php

declare(strict_types=1);

namespace App\Modules\Predio\Application\Actions;

use App\Modules\Predio\Application\Data\ZonaData;
use App\Modules\Predio\Contracts\PredioParametro;
use App\Modules\Predio\Domain\Models\Ubicacion;
use App\Modules\Predio\Domain\Models\Zona;
use App\Shared\Auth\Actor;
use App\Shared\Parametros\Parametros;

/**
 * Crea o edita una zona (§6.2: "las zonas y sectores son editables"). El tope es propio de la zona (D-246);
 * al crearla, si no se indica, arranca con el valor inicial que el cliente configuró (D-277).
 * Bajar el tope por debajo de lo ocupado está permitido: solo impide ubicar más.
 */
final readonly class GuardarZonaAction
{
    public function __construct(private Parametros $parametros) {}

    public function crear(Ubicacion $ubicacion, ZonaData $data, Actor $actor): Zona
    {
        return Zona::query()->create([
            'ubicacion_id' => $ubicacion->id,
            'letra' => mb_strtoupper(trim($data->letra)),
            'nombre' => $data->nombre,
            'tope' => $data->tope ?? $this->parametros->entero(PredioParametro::ZonaTopeInicial),
            'activo' => $data->activo,
            'orden' => $data->orden ?? 0,
            'created_by' => $actor->userId(),
            'updated_by' => $actor->userId(),
        ]);
    }

    public function editar(Zona $zona, ZonaData $data, Actor $actor): Zona
    {
        $zona->forceFill([
            'letra' => mb_strtoupper(trim($data->letra)),
            'nombre' => $data->nombre,
            'tope' => $data->tope ?? $zona->tope,
            'activo' => $data->activo,
            'orden' => $data->orden ?? $zona->orden,
            'updated_by' => $actor->userId(),
        ])->save();

        return $zona;
    }
}
