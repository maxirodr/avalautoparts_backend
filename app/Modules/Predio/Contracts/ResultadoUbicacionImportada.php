<?php

declare(strict_types=1);

namespace App\Modules\Predio\Contracts;

/**
 * Resultado de ubicar un vehículo importado. El tope nunca frena la carga (§8, D-277): si el lugar ya
 * estaba lleno se ubica igual y vuelve el aviso para el informe de la importación.
 */
final readonly class ResultadoUbicacionImportada
{
    public function __construct(
        public string $ubicacionVehiculoUuid,
        public ?string $aviso = null,
    ) {}
}
