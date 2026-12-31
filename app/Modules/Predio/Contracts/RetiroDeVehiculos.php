<?php

declare(strict_types=1);

namespace App\Modules\Predio\Contracts;

/**
 * El vehículo salió del predio (§6.1 «cuando un vehículo sale del predio, su zona y su sector quedan libres»; §6.4: el
 * marcado para compactar sigue ocupando «hasta que se lo llevan»). Cierra la ubicación vigente, que es lo único que
 * libera el lugar. La usa Stock al registrar que se llevaron el vehículo (o una de sus partes) a compactar.
 */
interface RetiroDeVehiculos
{
    /**
     * `estructuraId` null = el vehículo entero. Devuelve el nombre del lugar que quedó libre, o null si ya no figuraba
     * en ninguno (repetirlo no cambia nada).
     */
    public function retirar(int $casoId, ?int $estructuraId, ?int $actorId): ?string;
}
