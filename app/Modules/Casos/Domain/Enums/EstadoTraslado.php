<?php

declare(strict_types=1);

namespace App\Modules\Casos\Domain\Enums;

use App\Shared\Etiquetas\EstadoConEtiqueta;

/** El viaje completo de un vehículo, con todos sus tramos (§6.1). */
enum EstadoTraslado: string implements EstadoConEtiqueta
{
    case Pedido = 'pedido';
    case EnCurso = 'en_curso';
    case Completado = 'completado';
    case Cancelado = 'cancelado';

    public static function maquina(): string
    {
        return 'traslado.estado';
    }

    public static function circuito(): string
    {
        return 'Traslado del vehículo';
    }

    public function etiquetaInicial(): string
    {
        return match ($this) {
            self::Pedido => 'Pedido',
            self::EnCurso => 'En curso',
            self::Completado => 'Completado',
            self::Cancelado => 'Cancelado',
        };
    }

    public function colorInicial(): ?string
    {
        return null;
    }

    /** @return list<string> */
    public static function abiertos(): array
    {
        return [self::Pedido->value, self::EnCurso->value];
    }
}
