<?php

declare(strict_types=1);

namespace App\Modules\Casos\Contracts;

/**
 * Las fotos que saca el receptor al recibir el vehículo (§6.2) se suman a las del caso, en 3×2 como las demás (§6.1).
 * Predio las suma y las compara; Stock las muestra cuando la pieza no tiene foto propia.
 */
interface FotosDelCaso
{
    /**
     * Idempotente: la misma foto en el mismo caso devuelve la que ya estaba. `$mime` es el detectado por contenido
     * (JPEG, PNG, WebP, HEIC o HEIF).
     *
     * @return string uuid de la foto
     */
    public function agregarDeRecepcion(int $casoId, string $contenido, string $mime, ?string $nombreOriginal, ?int $recepcionId, ?int $subidoPor): string;

    /**
     * Las fotos de cada vehículo, en orden; la primera es la que lo representa. El que no tiene no viene.
     *
     * @param  list<int>  $casoIds
     * @return array<int, list<FotoDelVehiculo>> por caso_id
     */
    public function de(array $casoIds): array;
}
