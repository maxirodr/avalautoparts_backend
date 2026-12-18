<?php

declare(strict_types=1);

namespace App\Modules\Identidad\Application\Services;

use App\Modules\Identidad\Domain\Enums\ResultadoActividad;
use App\Modules\Identidad\Domain\Models\RegistroActividad;
use App\Shared\Auth\Origen;

/**
 * Escribe el registro de actividad (§5.2, ADR-004 §10). Dentro de la transacción de la operación
 * cuando la hay: si la operación no se confirma, no queda un registro falso. Nunca el cuerpo del request.
 */
final class RegistroDeActividad
{
    /**
     * @param  array<string, mixed>|null  $detalle  antes / después en cambios de permisos; nunca datos sensibles
     */
    public function registrar(
        string $accion,
        ResultadoActividad $resultado,
        ?int $userId,
        Origen $origen,
        ?int $ubicacionId = null,
        ?string $entidad = null,
        ?string $entidadUuid = null,
        ?array $detalle = null,
    ): void {
        RegistroActividad::query()->create([
            'user_id' => $userId,
            'accion' => $accion,
            'resultado' => $resultado,
            'entidad' => $entidad,
            'entidad_uuid' => $entidadUuid,
            'detalle' => $detalle,
            'ip' => $origen->ip === null ? null : (inet_pton($origen->ip) ?: null),
            'user_agent' => $origen->userAgent,
            'ubicacion_id' => $ubicacionId,
            'created_at' => now(),
        ]);
    }
}
