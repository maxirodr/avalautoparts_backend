<?php

declare(strict_types=1);

namespace App\Modules\Stock\Domain\Enums;

use App\Shared\Etiquetas\EstadoConEtiqueta;

/** El faltante (§6.4): abierto hasta que se resuelve; el que nace del rechazo de una orden espera la aprobación. */
enum EstadoFaltante: string implements EstadoConEtiqueta
{
    case Abierto = 'abierto';
    case EsperandoAprobacion = 'esperando_aprobacion';
    case Resuelto = 'resuelto';

    public static function maquina(): string
    {
        return 'faltante';
    }

    public static function circuito(): string
    {
        return 'Control de faltantes';
    }

    public function etiquetaInicial(): string
    {
        return match ($this) {
            self::Abierto => 'Por resolver',
            self::EsperandoAprobacion => 'Esperando aprobación',
            self::Resuelto => 'Resuelto',
        };
    }

    public function colorInicial(): ?string
    {
        return null;
    }
}
