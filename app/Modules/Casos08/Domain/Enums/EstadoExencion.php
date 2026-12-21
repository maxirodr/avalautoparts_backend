<?php

declare(strict_types=1);

namespace App\Modules\Casos08\Domain\Enums;

/** La exención de patentes se sigue hasta la resolución, no hasta la primera respuesta (§6.11). */
enum EstadoExencion: string
{
    case PorSolicitar = 'por_solicitar';
    case Presentada = 'presentada';
    case DerivadaExpediente = 'derivada_expediente';
    case Resuelta = 'resuelta';

    public function etiqueta(): string
    {
        return match ($this) {
            self::PorSolicitar => 'Todavía no solicitada',
            self::Presentada => 'Presentada, sin resolver',
            self::DerivadaExpediente => 'Derivada a un expediente',
            self::Resuelta => 'Resuelta',
        };
    }
}
