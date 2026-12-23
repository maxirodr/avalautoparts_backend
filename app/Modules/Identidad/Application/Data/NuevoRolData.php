<?php

declare(strict_types=1);

namespace App\Modules\Identidad\Application\Data;

final readonly class NuevoRolData
{
    /**
     * @param  list<string>  $basadoEn  uuids de roles cuyos permisos se copian: uno para dividir, varios para combinar
     * @param  string|null  $areaUuid  el área del rol; el administrador de un área la elige entre las suyas
     */
    public function __construct(
        public string $nombre,
        public bool $soloLectura,
        public bool $externo,
        public array $basadoEn,
        public ?string $areaUuid = null,
    ) {}
}
