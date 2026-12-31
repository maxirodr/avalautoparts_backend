<?php

declare(strict_types=1);

namespace App\Modules\Stock\Events;

use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;

/**
 * Se llevaron el vehículo (o la parte) a compactar (§6.4): su lugar quedó libre y lo que seguía puesto se fue con él.
 * `piezaIds`: las piezas que se compactaron puestas. Lo escucha Órdenes para cerrar lo que quedaba pedido sobre ellas;
 * la venta de chatarra de la Entrega 3 parte de acá.
 */
final readonly class VehiculoRetiradoParaCompactar implements ShouldDispatchAfterCommit
{
    /** @param  list<int>  $piezaIds */
    public function __construct(
        public int $compactacionId,
        public string $compactacionUuid,
        public int $casoId,
        public ?int $estructuraId,
        public array $piezaIds,
        public ?int $actorId,
    ) {}
}
