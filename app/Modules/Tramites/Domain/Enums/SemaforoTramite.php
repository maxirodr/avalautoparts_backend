<?php

declare(strict_types=1);

namespace App\Modules\Tramites\Domain\Enums;

use App\Shared\Etiquetas\EstadoConEtiqueta;

/** El mismo semáforo que usan hoy (§6.3). Sale del estado del trámite: en la base es una columna generada. */
enum SemaforoTramite: string implements EstadoConEtiqueta
{
    case Rojo = 'rojo';
    case Blanco = 'blanco';
    case Azul = 'azul';

    public static function maquina(): string
    {
        return 'tramite.semaforo';
    }

    public static function circuito(): string
    {
        return 'Semáforo del trámite';
    }

    public function etiquetaInicial(): string
    {
        return match ($this) {
            self::Rojo => 'Sin enviar',
            self::Blanco => 'Enviada',
            self::Azul => 'Finalizada',
        };
    }

    public function colorInicial(): string
    {
        return $this->value;
    }
}
