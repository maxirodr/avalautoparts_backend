<?php

declare(strict_types=1);

namespace App\Modules\Identidad\Application\Data;

final readonly class NuevoRolData
{
    /**
     * @param  list<string>  $basadoEn  uuids de roles cuyos permisos se copian: uno para dividir, varios para combinar
     */
    public function __construct(
        public string $nombre,
        public bool $soloLectura,
        public bool $externo,
        public array $basadoEn,
    ) {}
}
