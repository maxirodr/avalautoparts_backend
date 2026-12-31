<?php

declare(strict_types=1);

namespace App\Modules\Stock\Contracts;

use App\Shared\Exceptions\ReglaDeNegocioException;

/**
 * Lo que el buscador tiene anotado en su planilla de un vehículo (§10, E2-IMP-01): qué piezas siguen puestas y en
 * qué estado. Es la misma confirmación de las tandas (E1-STK-04), de a un renglón: las sugeridas pasan a confirmadas
 * o descartadas. La usa Importacion. Repetir el mismo renglón no cambia nada.
 */
interface RevisionDelBuscador
{
    /**
     * Entre las piezas de ese catálogo que el vehículo tiene puestas, `cuantasEstan` quedan confirmadas y el resto
     * descartadas (null = están todas; 0 = no está ninguna). Lo que otra persona ya revisó no se pisa.
     *
     * @param  string|null  $estadoConservacion  `muy_bueno`, `bueno`, `regular` o `malo`
     * @param  string  $referencia  de qué corrida de la importación salió, para la historia de la pieza
     *
     * @throws ReglaDeNegocioException `pieza_no_cargada` si el vehículo no tiene puesta ninguna pieza de esas
     */
    public function anotar(int $casoId, int $piezaCatalogoId, ?int $cuantasEstan, ?string $estadoConservacion, ?string $observacion, ?int $actorId, string $referencia): PiezasRevisadas;
}
