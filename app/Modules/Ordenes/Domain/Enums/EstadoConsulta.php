<?php

declare(strict_types=1);

namespace App\Modules\Ordenes\Domain\Enums;

use App\Shared\Etiquetas\EstadoConEtiqueta;

/** El hilo con el buscador (§6.5, C.5): espera la respuesta, está respondida, o el vendedor la cerró o pidió el desarme. */
enum EstadoConsulta: string implements EstadoConEtiqueta
{
    case Abierta = 'abierta';
    case Respondida = 'respondida';
    case Cerrada = 'cerrada';

    public static function maquina(): string
    {
        return 'consulta_buscador.estado';
    }

    public static function circuito(): string
    {
        return 'La consulta al buscador';
    }

    public function etiquetaInicial(): string
    {
        return match ($this) {
            self::Abierta => 'Esperando respuesta',
            self::Respondida => 'Respondida',
            self::Cerrada => 'Cerrada',
        };
    }

    public function colorInicial(): ?string
    {
        return null;
    }
}
