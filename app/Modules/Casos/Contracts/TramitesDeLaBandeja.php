<?php

declare(strict_types=1);

namespace App\Modules\Casos\Contracts;

/**
 * El semáforo del trámite que se ve en la bandeja de casos (§6.1, C.1). Lo implementa Tramites, que es quien lo
 * lleva: Casos no depende de él.
 */
interface TramitesDeLaBandeja
{
    /**
     * @param  list<int>  $casoIds
     * @return array<int, array{valor: string, etiqueta: string, color: string|null}> por caso_id; los que no tienen trámite no vienen
     */
    public function semaforos(array $casoIds): array;
}
