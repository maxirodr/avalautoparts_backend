<?php

declare(strict_types=1);

namespace App\Modules\Ordenes\Domain\Enums;

use App\Shared\Etiquetas\EstadoConEtiqueta;

/**
 * Pedida → en desarme → lista (§6.5), más los desvíos: esperando la autorización del trámite sin finalizar
 * (§6.3), esperando el auto (está donde no se desarma) y rechazada con su motivo. Estados exactos: §8, dudas.md.
 */
enum EstadoOrden: string implements EstadoConEtiqueta
{
    case EsperandoAutorizacion = 'esperando_autorizacion';
    case Pedida = 'pedida';
    case EsperandoAuto = 'esperando_auto';
    case EnDesarme = 'en_desarme';
    case Lista = 'lista';
    case Rechazada = 'rechazada';

    public static function maquina(): string
    {
        return 'orden_desarme.estado';
    }

    public static function circuito(): string
    {
        return 'La orden de desarme';
    }

    public function etiquetaInicial(): string
    {
        return match ($this) {
            self::EsperandoAutorizacion => 'Esperando autorización',
            self::Pedida => 'Pedida',
            self::EsperandoAuto => 'Esperando el auto',
            self::EnDesarme => 'En desarme',
            self::Lista => 'Lista',
            self::Rechazada => 'Rechazada',
        };
    }

    public function colorInicial(): ?string
    {
        return null;
    }

    /** Mientras está abierta, la pieza no se puede volver a pedir (una orden abierta por pieza). */
    public function abierta(): bool
    {
        return ! in_array($this, [self::Lista, self::Rechazada], true);
    }

    /** @return list<string> */
    public static function abiertas(): array
    {
        return array_values(array_map(fn (self $e): string => $e->value, array_filter(self::cases(), fn (self $e): bool => $e->abierta())));
    }
}
