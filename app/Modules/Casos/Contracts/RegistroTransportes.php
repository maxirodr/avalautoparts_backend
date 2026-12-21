<?php

declare(strict_types=1);

namespace App\Modules\Casos\Contracts;

/**
 * Alta de transportes y grúas desde la migración del sistema actual (E1-IMP-02). Lo usa Importacion.
 */
interface RegistroTransportes
{
    /** Idempotente: si ya hay un transporte con ese CUIT (UK `transportes.cuit`), devuelve su id sin cambiarlo. */
    public function registrarTransporte(TransporteMigrado $transporte): int;
}
