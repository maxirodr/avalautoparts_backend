<?php

declare(strict_types=1);

namespace App\Modules\Ordenes\Events;

/** El buscador contestó la consulta (§6.5): con eso el vendedor pide el desarme o la da por cerrada. */
final readonly class ConsultaBuscadorRespondida
{
    public function __construct(
        public int $consultaId,
        public string $consultaUuid,
        public int $casoId,
        public int $vendedorId,
        public ?int $actorId,
    ) {}
}
