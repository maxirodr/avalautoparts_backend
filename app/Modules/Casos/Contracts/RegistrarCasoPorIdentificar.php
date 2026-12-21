<?php

declare(strict_types=1);

namespace App\Modules\Casos\Contracts;

/**
 * El receptor registra un vehículo que llegó sin caso cargado (§6.2): queda "por identificar", **sin RP**. El RP lo
 * asigna administración al completar el alta (D-033). Lo usa Predio.
 */
interface RegistrarCasoPorIdentificar
{
    /** Idempotente por `$uuid` (generado en el celular, ADR-006). Devuelve el id del caso. */
    public function registrar(string $uuid, ?string $dominio, ?string $comentario, ?int $registradoPor): int;
}
