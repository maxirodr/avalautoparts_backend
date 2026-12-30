<?php

declare(strict_types=1);

namespace App\Modules\Tramites\Contracts;

/**
 * Las planillas del sistema actual nombran la pieza por su descripción ("Alternador"), no por el código oficial.
 * La equivalencia se busca en la descripción y en los alias del catálogo, sin tildes ni mayúsculas.
 */
interface PiezaDelCatalogoPorNombre
{
    /** La pieza del catálogo con ese nombre o alias; null si no hay ninguna o hay más de una que coincide. */
    public function porNombre(string $nombre): ?PiezaCatalogoData;
}
