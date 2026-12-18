<?php

declare(strict_types=1);

namespace App\Modules\Avisos\Application\Actions;

use App\Modules\Avisos\Domain\Models\PlantillaAviso;
use App\Shared\Auth\Actor;

/** El administrador corrige el texto armado de un aviso, con el mismo criterio que las palabras de los estados (DN-05). */
final class EditarPlantillaAction
{
    public function execute(PlantillaAviso $plantilla, string $asunto, string $cuerpo, bool $activo, Actor $actor): PlantillaAviso
    {
        $plantilla->forceFill([
            'asunto' => trim($asunto),
            'cuerpo' => trim($cuerpo),
            'activo' => $activo,
            'updated_by' => $actor->userId(),
        ])->save();

        return $plantilla;
    }
}
