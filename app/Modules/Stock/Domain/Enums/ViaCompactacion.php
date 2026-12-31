<?php

declare(strict_types=1);

namespace App\Modules\Stock\Domain\Enums;

/**
 * Desde dónde se decidió compactar (§6.4, §6.1): la lista de candidatos (lo habitual: ya no queda nada por recuperar),
 * el patio —«compactar al lado de desarmar», D-308— o la pantalla de logística (D-305).
 */
enum ViaCompactacion: string
{
    case Lista = 'lista';
    case Patio = 'patio';
    case Logistica = 'logistica';

    /** Compactar directo, sin pasar por el desarme de interior: pide confirmación y motivo (D-308). */
    public function esDirecta(): bool
    {
        return $this !== self::Lista;
    }
}
