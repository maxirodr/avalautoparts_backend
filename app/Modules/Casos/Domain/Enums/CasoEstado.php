<?php

declare(strict_types=1);

namespace App\Modules\Casos\Domain\Enums;

use App\Shared\Etiquetas\EstadoConEtiqueta;

/**
 * Estado del caso (modelo de datos §4.4). El "por identificar" no tiene RP hasta que administración completa el
 * alta (§6.2, D-033); el anulado conserva su RP para siempre (§6.1). Las transiciones válidas viven acá.
 */
enum CasoEstado: string implements EstadoConEtiqueta
{
    case PorIdentificar = 'por_identificar';
    case Activo = 'activo';
    case Historico = 'historico';
    case Anulado = 'anulado';

    public static function maquina(): string
    {
        return 'caso.estado';
    }

    public static function circuito(): string
    {
        return 'Estado del caso';
    }

    public function etiquetaInicial(): string
    {
        return match ($this) {
            self::PorIdentificar => 'Por identificar',
            self::Activo => 'Activo',
            self::Historico => 'Histórico',
            self::Anulado => 'Anulado',
        };
    }

    public function colorInicial(): ?string
    {
        return null;
    }

    public function puedePasarA(self $hacia): bool
    {
        return in_array($hacia, match ($this) {
            // No se anula sin RP: primero se completa el alta.
            self::PorIdentificar => [self::Activo],
            self::Activo => [self::Historico, self::Anulado],
            self::Historico, self::Anulado => [],
        }, true);
    }

    /** Sale de las listas de trabajo (§6.1: el anulado "sale de las listas de trabajo"). */
    public function esDeTrabajo(): bool
    {
        return $this === self::Activo || $this === self::PorIdentificar;
    }
}
