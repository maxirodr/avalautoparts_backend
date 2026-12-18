<?php

declare(strict_types=1);

namespace App\Shared\Obleas\Formatos;

/** Oblea histórica: 8 dígitos, con código de barras (suele empezar con cero). */
final class FormatoHistorico extends FormatoPorPatron
{
    public const string CLAVE = 'historica';

    public function clave(): string
    {
        return self::CLAVE;
    }

    protected function patron(): string
    {
        return '\d{8}';
    }
}
