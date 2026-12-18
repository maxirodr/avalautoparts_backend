<?php

declare(strict_types=1);

namespace App\Modules\Avisos\Infrastructure;

use App\Modules\Avisos\Contracts\RegistroMensajesPreseteados;
use App\Modules\Avisos\Contracts\Validacion;
use App\Modules\Avisos\Domain\Enums\Canal;
use App\Modules\Avisos\Domain\Models\PlantillaAviso;
use Illuminate\Support\Str;
use InvalidArgumentException;

/**
 * La grilla de mensajes del tracking del sistema actual pasa a ser las plantillas de correo al tramitador (DN-05):
 * cada movimiento es un tipo de aviso, con el movimiento como asunto y el mensaje como cuerpo.
 * Si ya existe, no pisa lo que haya editado el administrador.
 */
final class RegistroMensajesPreseteadosEnPlantillas implements RegistroMensajesPreseteados
{
    public function registrarMensajePreseteado(string $movimiento, string $texto): int
    {
        $movimiento = trim($movimiento);
        $tipo = rtrim(mb_substr(Str::slug($movimiento, '_'), 0, Validacion::TIPO_MAX), '_');

        if ($tipo === '' || trim($texto) === '') {
            throw new InvalidArgumentException('El mensaje preseteado necesita el movimiento y el texto.');
        }

        $plantilla = PlantillaAviso::query()->createOrFirst(
            ['tipo_aviso' => $tipo, 'canal' => Canal::Email],
            ['nombre' => mb_substr($movimiento, 0, 160), 'asunto' => mb_substr($movimiento, 0, 160), 'cuerpo' => trim($texto), 'activo' => true],
        );

        return $plantilla->id;
    }
}
