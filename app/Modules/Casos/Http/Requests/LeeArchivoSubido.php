<?php

declare(strict_types=1);

namespace App\Modules\Casos\Http\Requests;

use App\Modules\Casos\Application\Data\ArchivoSubido;
use Illuminate\Http\UploadedFile;
use LogicException;

/** El tipo sale del contenido (`finfo`), nunca de la extensión ni de lo que diga el navegador (ADR-007 §4). */
trait LeeArchivoSubido
{
    private function leer(string $campo): ArchivoSubido
    {
        $archivo = $this->file($campo);

        if (! $archivo instanceof UploadedFile) {
            throw new LogicException("El archivo [{$campo}] no llegó validado.");
        }

        return new ArchivoSubido(
            contenido: (string) $archivo->get(),
            mime: (string) $archivo->getMimeType(),
            nombreOriginal: mb_substr($archivo->getClientOriginalName(), 0, 255),
        );
    }
}
