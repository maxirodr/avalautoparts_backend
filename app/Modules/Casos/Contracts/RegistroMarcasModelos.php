<?php

declare(strict_types=1);

namespace App\Modules\Casos\Contracts;

/**
 * Alta de marcas y modelos desde la migración del sistema actual (E1-IMP-01). Lo usa Importacion.
 */
interface RegistroMarcasModelos
{
    /** Idempotente: si ya hay una marca con ese nombre (UK `marcas.nombre`), devuelve su id sin cambiarla. */
    public function registrarMarca(string $nombre): int;

    /** Idempotente por UK `(marca_id, nombre)`. */
    public function registrarModelo(int $marcaId, string $nombre): int;
}
