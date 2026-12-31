<?php

declare(strict_types=1);

namespace App\Modules\Stock\Domain\Enums;

use App\Shared\Etiquetas\EstadoConEtiqueta;

/**
 * La compactación de un vehículo (§6.4): espera a un superior si tiene algo pendiente; marcado «listo para compactar»
 * sigue ocupando su lugar; recién cuando se lo llevan queda retirado y el lugar, libre.
 */
enum EstadoCompactacion: string implements EstadoConEtiqueta
{
    case EsperandoAutorizacion = 'esperando_autorizacion';
    case Marcada = 'marcada';
    case Retirada = 'retirada';
    case NoAutorizada = 'no_autorizada';

    public static function maquina(): string
    {
        return 'compactacion';
    }

    public static function circuito(): string
    {
        return 'Compactación';
    }

    public function etiquetaInicial(): string
    {
        return match ($this) {
            self::EsperandoAutorizacion => 'Esperando autorización',
            self::Marcada => 'Listo para compactar',
            self::Retirada => 'Retirado',
            self::NoAutorizada => 'No autorizada',
        };
    }

    public function colorInicial(): ?string
    {
        return null;
    }

    /** Las que siguen valiendo: el vehículo (o la parte) no se vuelve a marcar mientras tenga una. */
    public function vigente(): bool
    {
        return $this !== self::NoAutorizada;
    }

    /** @return list<string> */
    public static function vigentes(): array
    {
        return [self::EsperandoAutorizacion->value, self::Marcada->value, self::Retirada->value];
    }
}
