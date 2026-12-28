<?php

declare(strict_types=1);

namespace App\Modules\Stock\Domain\Enums;

use App\Shared\Etiquetas\EstadoConEtiqueta;

/** La escala simple con la que se califica la pieza al stockearla (§6.4). Las palabras las edita el cliente (§8). */
enum EstadoConservacion: string implements EstadoConEtiqueta
{
    case MuyBueno = 'muy_bueno';
    case Bueno = 'bueno';
    case Regular = 'regular';
    case Malo = 'malo';

    public static function maquina(): string
    {
        return 'pieza.conservacion';
    }

    public static function circuito(): string
    {
        return 'Conservación de la pieza';
    }

    public function etiquetaInicial(): string
    {
        return match ($this) {
            self::MuyBueno => 'Muy bueno',
            self::Bueno => 'Bueno',
            self::Regular => 'Regular',
            self::Malo => 'Malo',
        };
    }

    public function colorInicial(): ?string
    {
        return null;
    }
}
