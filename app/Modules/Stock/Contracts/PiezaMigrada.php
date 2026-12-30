<?php

declare(strict_types=1);

namespace App\Modules\Stock\Contracts;

/**
 * Una pieza del stock del sistema actual (E1-IMP-04; modelo-datos §16.2). Con caso, sale de su RP; sin caso es una
 * pieza legada que se identifica por su código interno (DM-06). La oblea la asigna Tramites aparte.
 */
final readonly class PiezaMigrada
{
    public function __construct(
        public int $piezaCatalogoId,
        /** El depósito donde están sus estanterías. */
        public int $ubicacionId,
        public ?int $casoId = null,
        /** Nombre de la estantería de hoy (texto libre del sistema actual): se crea con ese nombre si no existe. */
        public ?string $estanteria = null,
        /** Se deriva de tener oblea (D-304). */
        public bool $conDocumentacion = false,
        public ?string $codigoInternoLegado = null,
        public ?string $codigoInternoAutoLegado = null,
        public ?string $numeroGrabado = null,
    ) {}
}
