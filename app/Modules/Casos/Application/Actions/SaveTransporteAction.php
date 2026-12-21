<?php

declare(strict_types=1);

namespace App\Modules\Casos\Application\Actions;

use App\Modules\Casos\Application\Data\TransporteData;
use App\Modules\Casos\Domain\Models\Transporte;
use App\Shared\Auth\Actor;
use App\Shared\Exceptions\ReglaDeNegocioException;
use Illuminate\Database\UniqueConstraintViolationException;

/** Alta o edición de un transporte o grúa, propio o de un tercero (§6.1). */
final class SaveTransporteAction
{
    public function execute(?string $uuid, TransporteData $data, Actor $actor): Transporte
    {
        $transporte = $uuid === null
            ? new Transporte(['created_by' => $actor->userId()])
            : Transporte::query()->where('uuid', $uuid)->firstOrFail();

        $transporte->fill([
            'razon_social' => $data->razonSocial,
            'cuit' => $data->cuit,
            'propio' => $data->propio,
            'emails' => $data->emails,
            'telefono' => $data->telefono,
            'direccion' => $data->direccion,
            'activo' => $data->activo,
            'updated_by' => $actor->userId(),
        ]);

        try {
            $transporte->save();
        } catch (UniqueConstraintViolationException) {
            throw new ReglaDeNegocioException('transporte_cuit_repetido', 'Ya hay un transporte con ese CUIT.');
        }

        return $transporte;
    }
}
