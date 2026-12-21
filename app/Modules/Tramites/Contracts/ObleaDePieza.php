<?php

declare(strict_types=1);

namespace App\Modules\Tramites\Contracts;

/** La oblea vigente de una pieza y qué se puede hacer con ella (§6.3, §6.4). */
final readonly class ObleaDePieza
{
    public function __construct(
        public string $numero,
        public bool $pegada,
        public bool $perdida,
        /** El trámite ya deja pegarla: en el 04D, con la aprobación; en el IPV, desde que se asigna. */
        public bool $sePuedePegar,
    ) {}
}
