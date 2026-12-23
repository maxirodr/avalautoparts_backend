<?php

declare(strict_types=1);

namespace App\Modules\Stock\Domain\Enums;

use App\Shared\Etiquetas\EstadoConEtiqueta;

/**
 * Si la pieza con documentación ya se puede vender (§6.3, los tres momentos). La sin documentación no aplica.
 * La mueve Tramites por eventos (`TramiteFinalizado`, `ObleaAsignada`).
 */
enum HabilitacionPieza: string implements EstadoConEtiqueta
{
    case NoAplica = 'no_aplica';
    case Pendiente = 'pendiente';
    case Autorizada = 'autorizada';
    case Habilitada = 'habilitada';

    public static function maquina(): string
    {
        return 'pieza.habilitacion';
    }

    public static function circuito(): string
    {
        return 'Habilitación de la pieza para la venta';
    }

    public function etiquetaInicial(): string
    {
        return match ($this) {
            self::NoAplica => 'Sin documentación',
            self::Pendiente => 'Pendiente de habilitación',
            self::Autorizada => 'Autorizada por el ente',
            self::Habilitada => 'Habilitada',
        };
    }

    public function colorInicial(): ?string
    {
        return null;
    }

    /** Con documentación, solo cuando el ente finalizó el trámite: que figure en el certificado todavía no alcanza (§6.3). */
    public function dejaVender(): bool
    {
        return $this === self::NoAplica || $this === self::Habilitada;
    }
}
