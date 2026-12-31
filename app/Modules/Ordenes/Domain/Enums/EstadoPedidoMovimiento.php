<?php

declare(strict_types=1);

namespace App\Modules\Ordenes\Domain\Enums;

use App\Shared\Etiquetas\EstadoConEtiqueta;

/**
 * El pedido de movimiento a las grúas (§6.5 «con su estado y su responsable»): espera que alguien lo tome, alguien lo
 * tomó, el vehículo llegó adonde se desarma, o ya no hace falta porque ninguna orden lo espera. Las palabras: §8.
 */
enum EstadoPedidoMovimiento: string implements EstadoConEtiqueta
{
    case Pendiente = 'pendiente';
    case Tomado = 'tomado';
    case Cumplido = 'cumplido';
    case Cancelado = 'cancelado';

    public static function maquina(): string
    {
        return 'pedido_movimiento.estado';
    }

    public static function circuito(): string
    {
        return 'El pedido de movimiento a las grúas';
    }

    public function etiquetaInicial(): string
    {
        return match ($this) {
            self::Pendiente => 'Pendiente',
            self::Tomado => 'Tomado',
            self::Cumplido => 'Llegó',
            self::Cancelado => 'Ya no hace falta',
        };
    }

    public function colorInicial(): ?string
    {
        return null;
    }

    public function abierto(): bool
    {
        return in_array($this, [self::Pendiente, self::Tomado], true);
    }

    /** @return list<string> */
    public static function abiertos(): array
    {
        return [self::Pendiente->value, self::Tomado->value];
    }
}
