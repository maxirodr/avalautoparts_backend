<?php

declare(strict_types=1);

namespace App\Modules\Tramites\Contracts;

use App\Modules\Casos\Contracts\CasoResumen;

/** Cómo está el trámite de un caso, para los módulos que dependen de él (arquitectura §2, Tramites). */
interface TramiteDeCaso
{
    /** Apto o no apto para desarmar, según el trámite. No mira Caso Complicado ni 08: eso lo sabe Casos. */
    public function aptitud(int $casoId): AptitudDelCaso;

    /**
     * Lo mismo que `aptitud`, en lote: las mismas consultas con dos casos que con cien.
     *
     * @param  list<CasoResumen>  $casos
     * @return array<int, AptitudDelCaso> por caso_id
     */
    public function aptitudes(array $casos): array;

    /**
     * En qué paso va el trámite de cada caso (`armando`, `enviado`…, los valores de su estado, con etiqueta editable).
     *
     * @param  list<int>  $casoIds
     * @return array<int, string> por caso; los que no llevan trámite no vienen
     */
    public function pasos(array $casoIds): array;
}
