<?php

declare(strict_types=1);

namespace App\Modules\Casos\Application\Actions;

use App\Modules\Casos\Application\Data\TramitadorData;
use App\Modules\Casos\Domain\Models\Compania;
use App\Modules\Casos\Domain\Models\Tramitador;
use App\Shared\Auth\Actor;
use App\Shared\Exceptions\ReglaDeNegocioException;
use Illuminate\Database\UniqueConstraintViolationException;

/** Un tramitador de la compañía con su correo (§6.1). Solo se edita desde su compañía (no se cruza de una a otra). */
final class SaveTramitadorAction
{
    public function execute(string $companiaUuid, ?string $tramitadorUuid, TramitadorData $data, Actor $actor): Tramitador
    {
        $compania = Compania::query()->where('uuid', $companiaUuid)->firstOrFail();

        $tramitador = $tramitadorUuid === null
            ? new Tramitador(['compania_id' => $compania->id, 'created_by' => $actor->userId()])
            : Tramitador::query()->where('uuid', $tramitadorUuid)->where('compania_id', $compania->id)->firstOrFail();

        $tramitador->fill([
            'nombre' => $data->nombre,
            'email' => $data->email,
            'telefono' => $data->telefono,
            'activo' => $data->activo,
            'updated_by' => $actor->userId(),
        ]);

        try {
            $tramitador->save();
        } catch (UniqueConstraintViolationException) {
            throw new ReglaDeNegocioException('tramitador_email_repetido', 'Esa compañía ya tiene un tramitador con ese correo.');
        }

        return $tramitador;
    }
}
