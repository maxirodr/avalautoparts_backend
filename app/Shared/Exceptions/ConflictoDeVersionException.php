<?php

declare(strict_types=1);

namespace App\Shared\Exceptions;

use RuntimeException;

/**
 * Otro guardado ganó primero (concurrencia optimista: dos pestañas, dos personas).
 * Se responde 409 con la versión vigente para que el front decida.
 */
final class ConflictoDeVersionException extends RuntimeException
{
    public function __construct(
        public readonly int $versionVigente,
        string $detalle = 'Otro guardado más reciente pisó estos datos. Recargá para ver lo último.',
    ) {
        parent::__construct($detalle);
    }
}
