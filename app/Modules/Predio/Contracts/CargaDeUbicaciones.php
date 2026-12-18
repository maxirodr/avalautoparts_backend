<?php

declare(strict_types=1);

namespace App\Modules\Predio\Contracts;

use App\Shared\Exceptions\ReglaDeNegocioException;

/**
 * La usa Importacion (E1-IMP-05, planilla de posiciones): ubica cada vehículo donde está hoy.
 * Avisa si el sector o la zona quedan por encima del tope, pero **nunca bloquea la carga** (D-277, DH-07).
 */
interface CargaDeUbicaciones
{
    /** @throws ReglaDeNegocioException si la ubicación, la zona o el sector no existen (la fila se rechaza) */
    public function ubicar(VehiculoImportado $vehiculo, int $actorId): ResultadoUbicacionImportada;
}
