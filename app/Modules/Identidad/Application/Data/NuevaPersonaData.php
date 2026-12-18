<?php

declare(strict_types=1);

namespace App\Modules\Identidad\Application\Data;

/** Alta de una persona (§5.1, C.11): con su correo, uno o más roles y las sucursales donde trabaja. */
final readonly class NuevaPersonaData
{
    /**
     * @param  list<string>  $rolUuids
     * @param  list<string>  $sucursalUuids  vacío = puede elegir cualquier sucursal propia al entrar
     */
    public function __construct(
        public string $nombre,
        public string $usuario,
        public string $email,
        public ?string $areaUuid,
        public array $rolUuids,
        public array $sucursalUuids,
    ) {}
}
