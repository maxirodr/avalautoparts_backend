<?php

declare(strict_types=1);

namespace App\Modules\Stock\Domain\Enums;

use App\Shared\Etiquetas\EstadoConEtiqueta;

/** El remito interno (§6.4): se arma, sale con su número y en destino se confirma pieza por pieza. */
enum EstadoRemito: string implements EstadoConEtiqueta
{
    case Armado = 'armado';
    case Despachado = 'despachado';
    case Recibido = 'recibido';
    case ConDiferencias = 'con_diferencias';

    public static function maquina(): string
    {
        return 'remito_interno';
    }

    public static function circuito(): string
    {
        return 'Remito interno';
    }

    public function etiquetaInicial(): string
    {
        return match ($this) {
            self::Armado => 'En preparación',
            self::Despachado => 'Despachado',
            self::Recibido => 'Recibido',
            self::ConDiferencias => 'Recibido con diferencias',
        };
    }

    public function colorInicial(): ?string
    {
        return null;
    }
}
