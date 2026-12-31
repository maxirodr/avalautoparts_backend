<?php

declare(strict_types=1);

namespace App\Modules\Stock\Contracts;

/**
 * Las piezas del stock que se pueden pedir a desarmar (§6.5). Lo lee Órdenes para pedir y encaminar una orden sin
 * tocar las tablas de Stock: Órdenes depende de Stock, nunca al revés (arquitectura §1, dudas.md DN-82). Solo lectura.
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
