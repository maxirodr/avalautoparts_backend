<?php

declare(strict_types=1);

namespace App\Modules\Casos\Contracts;

/** Buscar el caso de un vehículo (arquitectura §2, Casos): el receptor lo busca por patente, chasis o RP (§6.2). */
interface CasoLookup
{
    public function porId(int $casoId): ?CasoResumen;

    /**
     * Varios casos en una sola consulta. Todos tienen que existir.
     *
     * @param  list<int>  $casoIds
     * @return array<int, CasoResumen> por caso_id, en el orden pedido
     */
    public function porIds(array $casoIds): array;

    public function porUuid(string $uuid): ?CasoResumen;

    public function porRp(int $rp): ?CasoResumen;

    /**
     * Normaliza el dominio (sin espacios ni guiones). Puede haber más de un caso con el mismo dominio
     * (un anulado y uno nuevo): primero los que están en curso.
     *
     * @return list<CasoResumen>
     */
    public function porDominio(string $dominio): array;

    /** @return list<CasoResumen> */
    public function porChasis(string $numeroChasis): array;

    /**
     * Los casos activos menos los que se piden excluir, del más nuevo al más viejo.
     *
     * @param  list<int>  $casoIds
     * @return list<CasoResumen>
     */
    public function activosSalvo(array $casoIds, int $limite): array;
}
