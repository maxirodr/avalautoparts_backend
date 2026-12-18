<?php

declare(strict_types=1);

namespace App\Shared\Obleas\Formatos;

use App\Shared\Obleas\FormatoOblea;

/** Formato definido por un patrón: el número normalizado completo, y el mismo patrón suelto dentro de un escaneo. */
abstract class FormatoPorPatron implements FormatoOblea
{
    /** Patrón del número normalizado, sin delimitadores ni anclas (p. ej. `\d{8}`). */
    abstract protected function patron(): string;

    public function coincide(string $normalizado): bool
    {
        return preg_match('/^'.$this->patron().'$/', $normalizado) === 1
            && ltrim($normalizado, '0') !== '';
    }

    public function extraerDeCodigoEscaneado(string $contenido): ?string
    {
        $contenido = mb_strtoupper($contenido);

        if (preg_match_all('/(?<![A-Z0-9])'.$this->patron().'(?![A-Z0-9])/', $contenido, $coincidencias) < 1) {
            return null;
        }

        $distintos = array_values(array_unique($coincidencias[0]));

        if (count($distintos) !== 1 || ! $this->coincide($distintos[0])) {
            return null;
        }

        return $distintos[0];
    }
}
