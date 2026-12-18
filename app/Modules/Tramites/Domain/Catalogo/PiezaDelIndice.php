<?php

declare(strict_types=1);

namespace App\Modules\Tramites\Domain\Catalogo;

/** Lo que el índice del catálogo necesita saber de una pieza para hacer la correspondencia. */
final readonly class PiezaDelIndice
{
    /** @param list<string> $alias */
    public function __construct(
        public int $id,
        public string $descripcion,
        public bool $activa,
        public array $alias = [],
    ) {}
}
