<?php

declare(strict_types=1);

namespace App\Shared\Archivos;

/** Lo que se guarda: el contenido ya validado y a quién pertenece (ADR-007 §1). */
final readonly class ArchivoNuevo
{
    public function __construct(
        public string $contenido,
        public string $mime,
        public string $tipo,
        public string $propietarioModulo,
        public string $propietarioTipo,
        public string $propietarioUuid,
        public ?string $nombreOriginal = null,
        public ?int $subidoPor = null,
        public ?int $ancho = null,
        public ?int $alto = null,
        public ?int $derivadoDeId = null,
    ) {}
}
