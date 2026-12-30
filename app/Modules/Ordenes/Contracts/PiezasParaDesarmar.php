<?php

declare(strict_types=1);

namespace App\Modules\Ordenes\Contracts;

/**
 * Las piezas del stock que se pueden pedir a desarmar. La declara Ordenes y la implementa Stock (que ya escucha
 * los eventos de Ordenes): así Ordenes no lee las tablas de Stock y el sentido de la dependencia no cambia.
 */
interface PiezasParaDesarmar
{
    public function porUuid(string $uuid): ?PiezaParaDesarmar;

    /**
     * @param  list<int>  $piezaIds
     * @return array<int, PiezaParaDesarmar> por id; las que no existen no vienen
     */
    public function porIds(array $piezaIds): array;

    /**
     * Las que siguen puestas en el vehículo y no se descartaron, por código oficial del catálogo.
     *
     * @return list<PiezaParaDesarmar>
     */
    public function puestasDelVehiculo(int $casoId): array;
}
