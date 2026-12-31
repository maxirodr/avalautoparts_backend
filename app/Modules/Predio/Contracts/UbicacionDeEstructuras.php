<?php

declare(strict_types=1);

namespace App\Modules\Predio\Contracts;

/**
 * Dónde está cada parte de un vehículo partido (§6.4, D-281): el chasis y la cabina conservan el RP del vehículo y
 * cada uno tiene su propia ubicación. La usa Stock, que es el dueño de las estructuras; `parte` es `chasis` o `cabina`.
 */
interface UbicacionDeEstructuras
{
    /**
     * Parte la ubicación del vehículo: cierra la del vehículo entero y abre una por parte en el mismo lugar.
     * Repetirlo no cambia nada. El vehículo tiene que estar parado en un predio.
     *
     * @param  array<int, string>  $partes  estructura_id → `chasis` | `cabina`
     */
    public function partir(int $casoId, array $partes, ?int $actorId): void;

    /** La deja en un sector del predio, con el tope de siempre. `uuid` del celular = idempotencia. */
    public function ubicarEnSector(int $casoId, int $estructuraId, string $parte, string $sectorUuid, ?int $actorId, ?string $uuid = null): UbicacionActual;

    /** La deja en un lugar del depósito de autopartes (una estantería de Stock, que ya la validó). */
    public function guardarEnDeposito(int $casoId, int $estructuraId, string $parte, int $ubicacionId, int $estanteriaId, ?int $actorId, ?string $uuid = null): UbicacionActual;

    /**
     * @param  list<int>  $estructuraIds
     * @return array<int, UbicacionActual> por estructura_id; las que no tienen ubicación no vienen
     */
    public function actuales(array $estructuraIds): array;

    /**
     * Cuántas partes hay guardadas hoy en cada lugar del depósito.
     *
     * @param  list<int>  $estanteriaIds
     * @return array<int, int> estanteria_id → cantidad
     */
    public function guardadasPorEstanteria(array $estanteriaIds): array;
}
