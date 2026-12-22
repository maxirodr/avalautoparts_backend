<?php

declare(strict_types=1);

namespace App\Modules\Tramites\Domain\Ports;

/** El correo del reiterativo (§6.3). Sale por la cola y recién después del commit. */
interface CorreoAlRegistro
{
    public function encolar(int $reenvioId, string $asunto, string $cuerpo): void;
}
