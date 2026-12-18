<?php

declare(strict_types=1);

namespace App\Shared\Obleas\Formatos;

/**
 * Oblea nueva (provisoria y definitiva): 2 letras + 8 dígitos, con QR.
 * El QR trae además datos del vehículo (D-195): de su contenido se extrae el número.
 */
final class FormatoNuevo extends FormatoPorPatron
{
    public const string CLAVE = 'nueva';

    public function clave(): string
    {
        return self::CLAVE;
    }

    protected function patron(): string
    {
        return '[A-Z]{2}\d{8}';
    }
}
