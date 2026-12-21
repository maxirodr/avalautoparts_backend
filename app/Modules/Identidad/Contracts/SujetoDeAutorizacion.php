<?php

declare(strict_types=1);

namespace App\Modules\Identidad\Contracts;

/** Sobre qué se pide la autorización: el tipo (`caso`), su id (lo usa el módulo dueño) y su uuid (para el enlace). */
final readonly class SujetoDeAutorizacion
{
    public function __construct(
        public string $tipo,
        public int $id,
        public string $uuid,
    ) {}
}
