<?php

declare(strict_types=1);

namespace App\Modules\Identidad\Application\Queries;

use App\Models\User;
use App\Modules\Identidad\Application\Services\AdministracionDePersonas;
use App\Modules\Identidad\Contracts\PermisoResolver;
use App\Modules\Identidad\Domain\Models\Rol;
use App\Modules\Predio\Contracts\Ubicaciones;
use App\Modules\Predio\Contracts\UbicacionResumen;
use Carbon\CarbonImmutable;

/**
 * Lo que el SPA necesita de la persona con sesión (GET /me, ADR-004 §8): sus permisos efectivos para
 * armar el menú y los guards (solo UI: el backend vuelve a chequear todo), sus roles y su sucursal.
 */
final readonly class PerfilQuery
{
    public function __construct(
        private PermisoResolver $permisos,
        private AdministracionDePersonas $administracion,
        private SucursalesPermitidas $sucursales,
        private Ubicaciones $ubicaciones,
    ) {}

    /** @return array<string, mixed> */
    public function de(User $user, ?int $sucursalId, ?int $turnoVenceAt): array
    {
        $sucursal = $sucursalId === null ? null : $this->ubicaciones->porId($sucursalId);

        return [
            'uuid' => $user->uuid,
            'nombre' => $user->name,
            'usuario' => $user->usuario,
            'email' => $user->email,
            'roles' => $user->roles()->where('activo', true)->orderBy('nombre')->get()
                ->map(fn (Rol $rol): array => ['uuid' => $rol->uuid, 'nombre' => $rol->nombre])->values()->all(),
            'permisos' => $this->permisos->efectivos($user->id),
            // Incluye al administrador de un área, que no tiene casillero (§5.2): abre la pantalla de Usuarios.
            'administra_personas' => $this->administracion->alcanceDe($user->id)->administraPersonas(),
            'sucursal' => $sucursal === null ? null : $this->sucursal($sucursal),
            'sucursales' => array_map($this->sucursal(...), $this->sucursales->de($user->id)),
            'turno_vence_at' => $turnoVenceAt === null ? null : CarbonImmutable::createFromTimestamp($turnoVenceAt)->toIso8601String(),
        ];
    }

    /** @return array{uuid: string, nombre: string} */
    private function sucursal(UbicacionResumen $ubicacion): array
    {
        return ['uuid' => $ubicacion->uuid, 'nombre' => $ubicacion->nombre];
    }
}
