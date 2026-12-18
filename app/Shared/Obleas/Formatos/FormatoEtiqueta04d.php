<?php

declare(strict_types=1);

namespace App\Shared\Obleas\Formatos;

/** Etiqueta de la planilla del 04D: 10 dígitos (la misma serie que la histórica, con más ceros adelante). */
final class FormatoEtiqueta04d extends FormatoPorPatron
{
    public const string CLAVE = 'etiqueta_04d';

    public function clave(): string
    {
        return self::CLAVE;
    }

    protected function patron(): string
    {
        return '\d{10}';
    }
}
