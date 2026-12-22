<?php

declare(strict_types=1);

namespace App\Modules\Avisos\Infrastructure;

use App\Modules\Avisos\Contracts\TextoDeCorreo;
use App\Modules\Avisos\Contracts\TextosDeCorreo;
use App\Modules\Avisos\Domain\Enums\Canal;
use App\Modules\Avisos\Domain\Models\PlantillaAviso;
use App\Modules\Avisos\Domain\Rules\TextoConVariables;

final class TextosDeCorreoEnPlantillas implements TextosDeCorreo
{
    public function armar(string $tipo, array $variables): ?TextoDeCorreo
    {
        $plantilla = PlantillaAviso::query()->where(['tipo_aviso' => $tipo, 'canal' => Canal::Email, 'activo' => true])->first();

        return $plantilla === null ? null : new TextoDeCorreo(
            TextoConVariables::armar($plantilla->asunto, $variables),
            TextoConVariables::armar($plantilla->cuerpo, $variables),
        );
    }
}
