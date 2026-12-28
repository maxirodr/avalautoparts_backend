<?php

declare(strict_types=1);

namespace App\Modules\Stock\Domain\Enums;

use App\Shared\Etiquetas\EstadoConEtiqueta;

/** Lo que el sistema propone vs. lo que alguien vio (§6.2, §6.4): sugerida, confirmada o descartada. */
enum ConfirmacionPieza: string implements EstadoConEtiqueta
{
    case Sugerida = 'sugerida';
    case Confirmada = 'confirmada';
    case Descartada = 'descartada';

    public static function maquina(): string
    {
        return 'pieza.confirmacion';
    }

    public static function circuito(): string
    {
        return 'Confirmación de la pieza';
    }

    public function etiquetaInicial(): string
    {
        return match ($this) {
            self::Sugerida => 'A confirmar',
            self::Confirmada => 'Confirmada',
            self::Descartada => 'Descartada',
        };
    }

    public function colorInicial(): ?string
    {
        return null;
    }
}
