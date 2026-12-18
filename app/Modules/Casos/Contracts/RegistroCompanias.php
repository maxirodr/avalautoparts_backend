<?php

declare(strict_types=1);

namespace App\Modules\Casos\Contracts;

/**
 * Alta de compañías y sus tramitadores desde la migración del sistema actual (E1-IMP-02). Lo usa Importacion.
 * Quedan elegibles en el alta del caso.
 *
 * TODO(Línea B — Casos): implementar en Casos\Infrastructure y bindear en CasosServiceProvider
 * cuando existan `companias` / `tramitadores` (modelo-datos §4.4).
 */
interface RegistroCompanias
{
    /**
     * Idempotente: si ya hay una compañía con ese CUIT (UK `companias.cuit`), devuelve su id sin cambiarla.
     * Sin CUIT, la re-ejecución la protege `mapeo_legado` del lado de Importacion.
     */
    public function registrarCompania(CompaniaMigrada $compania): int;

    public function buscarCompaniaPorCuit(string $cuit): ?int;

    /** Comparación sin tildes ni mayúsculas. Null si no hay ninguna o hay más de una con ese nombre. */
    public function buscarCompaniaPorRazonSocial(string $razonSocial): ?int;

    /** Idempotente: si la compañía ya tiene un tramitador con ese correo, devuelve su id. */
    public function registrarTramitador(int $companiaId, TramitadorMigrado $tramitador): int;
}
