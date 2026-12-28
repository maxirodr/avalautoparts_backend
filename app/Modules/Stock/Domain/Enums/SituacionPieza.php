<?php

declare(strict_types=1);

namespace App\Modules\Stock\Domain\Enums;

use App\Shared\Etiquetas\EstadoConEtiqueta;

/** Dónde está físicamente la pieza (§6.4): todavía puesta en el vehículo, desarmada, en estantería… */
enum SituacionPieza: string implements EstadoConEtiqueta
{
    case Puesta = 'puesta';
    case Desarmada = 'desarmada';
    case EnEstanteria = 'en_estanteria';
    case EnTransito = 'en_transito';
    case Entregada = 'entregada';
    case Compactada = 'compactada';
    case DadaDeBaja = 'dada_de_baja';

    public static function maquina(): string
    {
        return 'pieza.situacion';
    }

    public static function circuito(): string
    {
        return 'Dónde está la pieza';
    }

    public function etiquetaInicial(): string
    {
        return match ($this) {
            self::Puesta => 'En el vehículo',
            self::Desarmada => 'Desarmada',
            self::EnEstanteria => 'En estantería',
            self::EnTransito => 'Viajando',
            self::Entregada => 'Entregada',
            self::Compactada => 'Compactada',
            self::DadaDeBaja => 'Dada de baja',
        };
    }

    public function colorInicial(): ?string
    {
        return null;
    }

    /** La pieza sigue en el mostrador mientras se puede vender o pedir (ADR-008 §1). */
    public function visibleEnMostrador(): bool
    {
        return in_array($this, [self::Puesta, self::Desarmada, self::EnEstanteria, self::EnTransito], true);
    }
}
