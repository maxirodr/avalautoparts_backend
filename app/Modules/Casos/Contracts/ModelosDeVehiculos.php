<?php

declare(strict_types=1);

namespace App\Modules\Casos\Contracts;

/** Lectura de las marcas y modelos (§6.1). La usa Stock para la tabla de piezas equivalentes entre modelos (§6.5). */
interface ModelosDeVehiculos
{
    /**
     * Los modelos activos de marcas activas, por marca y nombre.
     *
     * @return list<ModeloDeVehiculo>
     */
    public function activos(): array;

    /**
     * @param  list<int>  $modeloIds
     * @return array<int, ModeloDeVehiculo> por modelo_id; los que no existen no vienen
     */
    public function porIds(array $modeloIds): array;
}
