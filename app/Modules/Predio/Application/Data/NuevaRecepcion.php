<?php

declare(strict_types=1);

namespace App\Modules\Predio\Application\Data;

use Carbon\CarbonImmutable;

/** Lo que manda el celular al dar por recibido. `uuid` lo genera el celular; `recibidaAt`, la hora en que lo cargó. */
final readonly class NuevaRecepcion
{
    /**
     * @param  list<DiferenciaMarcada>  $diferencias
     * @param  list<string>  $piezasConfirmadas  uuid del catálogo
     */
    public function __construct(
        public string $uuid,
        public string $casoUuid,
        public string $sectorUuid,
        public ?CarbonImmutable $recibidaAt = null,
        public ?string $comentario = null,
        public array $diferencias = [],
        public array $piezasConfirmadas = [],
    ) {}
}
