<?php

declare(strict_types=1);

namespace App\Modules\Casos\Contracts;

/** Llevar a la ficha los datos que trae la planilla del ente, sin pisar lo que ya está cargado (§6.3, ADR-009 §4). */
interface CompletarFicha
{
    /** @return list<DiferenciaConLaFicha> */
    public function diferencias(int $casoId, DatosDeLaPlanilla $planilla): array;

    /** Carga solo lo que en la ficha está vacío. */
    public function completar(int $casoId, DatosDeLaPlanilla $planilla, ?int $actorId): void;
}
