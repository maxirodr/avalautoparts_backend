<?php

declare(strict_types=1);

namespace App\Modules\Predio\Application\Actions;

use App\Modules\Predio\Application\Data\SectorData;
use App\Modules\Predio\Contracts\PredioParametro;
use App\Modules\Predio\Domain\Models\Sector;
use App\Modules\Predio\Domain\Models\Zona;
use App\Shared\Auth\Actor;
use App\Shared\Exceptions\ReglaDeNegocioException;
use App\Shared\Parametros\Parametros;

/**
 * Crea o edita un sector (§6.2). Un sector común lleva número y tope (valor inicial del parámetro si no se
 * indica, D-277); la ubicación provisoria ("donde se descarga") puede no tener número ni tope.
 */
final readonly class GuardarSectorAction
{
    public function __construct(private Parametros $parametros) {}

    public function crear(Zona $zona, SectorData $data, Actor $actor): Sector
    {
        $this->validar($data);

        return Sector::query()->create([
            'zona_id' => $zona->id,
            'numero' => $data->numero,
            'nombre' => $data->nombre,
            'es_provisorio' => $data->esProvisorio,
            'tope' => $data->tope ?? ($data->esProvisorio ? null : $this->parametros->entero(PredioParametro::SectorTopeInicial)),
            'activo' => $data->activo,
            'created_by' => $actor->userId(),
            'updated_by' => $actor->userId(),
        ]);
    }

    public function editar(Sector $sector, SectorData $data, Actor $actor): Sector
    {
        $this->validar($data);

        $sector->forceFill([
            'numero' => $data->numero,
            'nombre' => $data->nombre,
            'es_provisorio' => $data->esProvisorio,
            'tope' => $data->esProvisorio ? $data->tope : ($data->tope ?? $sector->tope),
            'activo' => $data->activo,
            'updated_by' => $actor->userId(),
        ])->save();

        return $sector;
    }

    private function validar(SectorData $data): void
    {
        if (! $data->esProvisorio && $data->numero === null) {
            throw new ReglaDeNegocioException('sector_sin_numero', 'Indicá el número del sector.');
        }
    }
}
