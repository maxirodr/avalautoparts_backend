<?php

declare(strict_types=1);

namespace App\Modules\Ordenes\Domain\Enums;

use App\Shared\Etiquetas\EstadoConEtiqueta;

/**
 * Por qué no se puede cumplir la orden (§6.5, C.5 «Rechazo con motivo»). Si la pieza estaba rota o no está en el
 * vehículo, el stock tiene que corregirse: ese ajuste espera la aprobación de un superior (dudas.md).
 */
enum MotivoRechazo: string implements EstadoConEtiqueta
{
    case Rota = 'rota';
    case NoEraLaPedida = 'no_era';
    case NoEstaEnElVehiculo = 'no_esta';
    case Otro = 'otro';

    public static function maquina(): string
    {
        return 'orden.motivo_rechazo';
    }

    public static function circuito(): string
    {
        return 'Motivos de rechazo de una orden';
    }

    public function colorInicial(): ?string
    {
        return null;
    }

    public function etiquetaInicial(): string
    {
        return match ($this) {
            self::Rota => 'La pieza estaba rota',
            self::NoEraLaPedida => 'No era la pieza pedida',
            self::NoEstaEnElVehiculo => 'No está en el vehículo',
            self::Otro => 'Otro motivo',
        };
    }

    public function corrigeElStock(): bool
    {
        return in_array($this, [self::Rota, self::NoEstaEnElVehiculo], true);
    }
}
