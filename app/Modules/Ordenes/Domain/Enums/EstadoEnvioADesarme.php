<?php

declare(strict_types=1);

namespace App\Modules\Ordenes\Domain\Enums;

use App\Shared\Etiquetas\EstadoConEtiqueta;

/**
 * El vehículo que logística mandó al desarme de interior (§6.1): espera que lo lleven, ya está donde se hace ese
 * desarme, o ya no hace falta (se decidió compactarlo). Las palabras: §8.
 */
enum EstadoEnvioADesarme: string implements EstadoConEtiqueta
{
    case Pendiente = 'pendiente';
    case Cumplido = 'cumplido';
    case Cancelado = 'cancelado';

    public static function maquina(): string
    {
        return 'envio_a_desarme.estado';
    }

    public static function circuito(): string
    {
        return 'El vehículo mandado al desarme de interior';
    }

    public function etiquetaInicial(): string
    {
        return match ($this) {
            self::Pendiente => 'Esperando que lo lleven',
            self::Cumplido => 'En el desarme de interior',
            self::Cancelado => 'Ya no hace falta',
        };
    }

    public function colorInicial(): ?string
    {
        return null;
    }
}
