<?php

declare(strict_types=1);

namespace App\Modules\Identidad\Application\Data;

/** Lo que se cambia de una persona; null = no se toca (el área, además, puede quedar vacía a propósito). */
final readonly class CambiosDePersonaData
{
    /**
     * @param  list<string>|null  $sucursalUuids
     */
    public function __construct(
        public ?string $nombre = null,
        public ?string $usuario = null,
        public ?string $email = null,
        public bool $cambiaArea = false,
        public ?string $areaUuid = null,
        public ?array $sucursalUuids = null,
        public ?bool $activo = null,
    ) {}
}
