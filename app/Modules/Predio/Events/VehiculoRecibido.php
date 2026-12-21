<?php

declare(strict_types=1);

namespace App\Modules\Predio\Events;

use App\Modules\Predio\Contracts\DiferenciaDeRecepcion;

/**
 * El receptor dio por recibido el vehículo (§6.2). **Sync**: se despacha dentro de la transacción de la recepción
 * (Stock carga las piezas). Un reenvío del celular no lo vuelve a publicar.
 */
final readonly class VehiculoRecibido
{
    /**
     * @param  list<DiferenciaDeRecepcion>  $diferencias
     * @param  list<string>  $piezasConfirmadas  uuid del catálogo de las que el receptor vio
     */
    public function __construct(
        public int $casoId,
        public string $recepcionUuid,
        public bool $porIdentificar,
        public ?int $actorId,
        public array $diferencias = [],
        public array $piezasConfirmadas = [],
    ) {}
}
