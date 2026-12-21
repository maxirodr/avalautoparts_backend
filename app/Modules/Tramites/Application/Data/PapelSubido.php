<?php

declare(strict_types=1);

namespace App\Modules\Tramites\Application\Data;

/** Un archivo ya validado que acompaña a una compra o a la denuncia de una oblea. */
final readonly class PapelSubido
{
    public function __construct(
        public string $contenido,
        public string $mime,
        public string $nombre,
    ) {}
}
