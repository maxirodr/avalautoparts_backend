<?php

declare(strict_types=1);

namespace App\Modules\Casos\Events;

/** Se subió el formulario del motor de un 04CAM (§6.1). **Sync**: Stock lo ata a la pieza en la misma transacción. */
final readonly class DocumentoDelMotorCargado
{
    public function __construct(
        public int $casoId,
        public ?int $actorId,
    ) {}
}
