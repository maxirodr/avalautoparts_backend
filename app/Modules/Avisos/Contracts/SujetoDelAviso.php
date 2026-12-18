<?php

declare(strict_types=1);

namespace App\Modules\Avisos\Contracts;

/**
 * Lo que originó el aviso, para el acceso directo: el tipo de entidad (`caso`, `tramite`, `orden`…)
 * y su uuid. El front arma el enlace; el backend nunca guarda una URL.
 */
final readonly class SujetoDelAviso
{
    public function __construct(
        public string $tipo,
        public string $uuid,
    ) {}
}
