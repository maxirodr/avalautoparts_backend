<?php

declare(strict_types=1);

namespace App\Modules\Casos\Application\Actions;

use App\Modules\Casos\Application\Data\CompaniaData;
use App\Modules\Casos\Domain\Models\Compania;
use App\Shared\Auth\Actor;
use App\Shared\Exceptions\ReglaDeNegocioException;
use Illuminate\Database\UniqueConstraintViolationException;

/** Alta o edición de una compañía (§6.1: la lista se administra desde el sistema). Se desactiva, no se borra. */
final class SaveCompaniaAction
{
    public function execute(?string $uuid, CompaniaData $data, Actor $actor): Compania
    {
        $compania = $uuid === null
            ? new Compania(['created_by' => $actor->userId()])
            : Compania::query()->where('uuid', $uuid)->firstOrFail();

        $compania->fill([
            'razon_social' => $data->razonSocial,
            'cuit' => $data->cuit,
            'emails' => $data->emails,
            'telefono' => $data->telefono,
            'direccion' => $data->direccion,
            'costo_04c' => $data->costo04c,
            'activo' => $data->activo,
            'updated_by' => $actor->userId(),
        ]);

        try {
            $compania->save();
        } catch (UniqueConstraintViolationException) {
            throw new ReglaDeNegocioException('compania_cuit_repetido', 'Ya hay una compañía con ese CUIT.');
        }

        return $compania;
    }
}
