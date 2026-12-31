<?php

declare(strict_types=1);

namespace App\Modules\Stock\Application\Data;

use App\Modules\Stock\Domain\Models\Pieza;
use App\Modules\Stock\Domain\Rules\CompactacionPermitida;
use Illuminate\Support\Collection;

/**
 * Lo que el sistema controla antes de dejar marcar un vehículo para compactar (§6.4, C.4): si está dado de baja, si el
 * trámite de sus piezas está finalizado, y qué tiene **lo que sigue puesto**: piezas señadas o comprometidas y órdenes
 * abiertas. Lo que ya se sacó y está en el depósito no cuenta.
 */
final readonly class ControlDeCompactacion
{
    /**
     * @param  Collection<int, Pieza>  $puestas  las piezas que siguen puestas en el vehículo o en esa parte
     * @param  Collection<int, Pieza>  $comprometidas  de las puestas, las señadas, comprometidas o vendidas
     * @param  list<int>  $conOrdenAbierta  ids de las puestas que tienen una orden de desarme abierta
     */
    public function __construct(
        public bool $dadoDeBaja,
        public bool $tramiteFinalizado,
        public Collection $puestas,
        public Collection $comprometidas,
        public array $conOrdenAbierta,
    ) {}

    /** @return array<string, string> lo que tiene que autorizar un superior; vacío si no hay nada pendiente */
    public function pendientes(): array
    {
        return CompactacionPermitida::pendientes($this->tramiteFinalizado, $this->comprometidas->count(), count($this->conOrdenAbierta));
    }
}
