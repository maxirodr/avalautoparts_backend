<?php

declare(strict_types=1);

namespace App\Modules\Tramites\Domain\Enums;

/** La vida de una oblea (modelo de datos §9.3). De `asignada` no se vuelve: es de esa pieza para siempre. */
enum ObleaEstado: string
{
    case Comprada = 'comprada';
    case Llegada = 'llegada';
    case Disponible = 'disponible';
    case Emitida = 'emitida';
    case Asignada = 'asignada';
    case Reemplazada = 'reemplazada';
    case DadaDeBaja = 'dada_de_baja';
    case Denunciada = 'denunciada';

    public function puedePasarA(self $hacia): bool
    {
        return in_array($hacia, match ($this) {
            self::Comprada => [self::Llegada],
            self::Llegada => [self::Disponible],
            self::Disponible => [self::Asignada, self::DadaDeBaja],
            self::Emitida => [self::Asignada],
            self::Asignada => [self::Reemplazada],
            self::DadaDeBaja => [self::Denunciada],
            self::Reemplazada, self::Denunciada => [],
        }, true);
    }
}
