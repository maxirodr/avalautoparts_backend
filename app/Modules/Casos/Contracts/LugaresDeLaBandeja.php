<?php

declare(strict_types=1);

namespace App\Modules\Casos\Contracts;

/** Dónde está parado cada vehículo, para la bandeja de casos (§6.1, C.1). Lo implementa Predio: Casos no depende de él. */
interface LugaresDeLaBandeja
{
    /**
     * @param  list<int>  $casoIds
     * @return array<int, string> por caso_id, listo para mostrar; los que no están en ningún predio no vienen
     */
    public function etiquetas(array $casoIds): array;

    /**
     * @param  list<string>  $ubicacionUuids
     * @return array<string, string> uuid → nombre
     */
    public function nombres(array $ubicacionUuids): array;

    /**
     * Los predios propios activos, en el orden del cliente, con los casos que hay en cada uno.
     *
     * @return list<array{uuid: string, nombre: string, casos: list<int>}>
     */
    public function predios(): array;
}
