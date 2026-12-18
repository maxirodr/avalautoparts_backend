<?php

declare(strict_types=1);

namespace App\Modules\Identidad\Infrastructure;

use App\Modules\Identidad\Contracts\PermisoResolver;
use App\Modules\Identidad\Domain\Enums\EfectoAjuste;
use App\Shared\Permisos\TipoPermiso;
use BackedEnum;
use Illuminate\Contracts\Cache\Repository as Cache;
use Illuminate\Support\Facades\DB;

/**
 * Resolver de la matriz con cache por usuario y versión global (ADR-004 §3 y §9).
 * Reglas: los roles se suman; el ajuste "quita" se aplica último y gana; un rol de solo lectura
 * nunca aporta permisos de escritura; con un rol externo se quitan los protegidos y los de administración.
 */
final class PermisoResolverCacheado implements PermisoResolver
{
    private const int TTL_SECONDS = 600;

    /** @var array<string, list<string>> por request: evita ir a la cache en cada chequeo */
    private array $memoria = [];

    public function __construct(
        private readonly Cache $cache,
        private readonly VersionPermisos $version,
    ) {}

    public function tiene(int $userId, BackedEnum|string $permiso): bool
    {
        $clave = $permiso instanceof BackedEnum ? (string) $permiso->value : $permiso;

        return in_array($clave, $this->efectivos($userId), true);
    }

    public function efectivos(int $userId): array
    {
        $cacheKey = "permisos:{$this->version->actual()}:user:{$userId}";

        return $this->memoria[$cacheKey] ??= $this->cache->remember(
            $cacheKey,
            self::TTL_SECONDS,
            fn (): array => $this->calcular($userId),
        );
    }

    /** @return list<string> */
    private function calcular(int $userId): array
    {
        $activo = DB::table('users')->where('id', $userId)->value('activo');

        if ((bool) $activo !== true) {
            return [];
        }

        $roles = DB::table('rol_user')
            ->join('roles', 'roles.id', '=', 'rol_user.rol_id')
            ->where('rol_user.user_id', $userId)
            ->where('roles.activo', true)
            ->get(['roles.id', 'roles.solo_lectura', 'roles.externo']);

        $deRoles = DB::table('rol_permiso')
            ->join('permisos', 'permisos.id', '=', 'rol_permiso.permiso_id')
            ->join('roles', 'roles.id', '=', 'rol_permiso.rol_id')
            ->whereIn('rol_permiso.rol_id', $roles->pluck('id'))
            ->where('permisos.obsoleto', false)
            ->where(fn ($q) => $q->where('roles.solo_lectura', false)->orWhere('permisos.tipo', TipoPermiso::Lectura->value))
            ->pluck('permisos.clave')
            ->all();

        $ajustes = DB::table('user_permiso_ajuste')
            ->join('permisos', 'permisos.id', '=', 'user_permiso_ajuste.permiso_id')
            ->where('user_permiso_ajuste.user_id', $userId)
            ->where('permisos.obsoleto', false)
            ->get(['permisos.clave', 'user_permiso_ajuste.efecto']);

        $concedidos = $ajustes->where('efecto', EfectoAjuste::Concede->value)->pluck('clave')->all();
        $quitados = $ajustes->where('efecto', EfectoAjuste::Quita->value)->pluck('clave')->all();

        $efectivos = array_diff(array_unique([...$deRoles, ...$concedidos]), $quitados);

        if ($roles->contains(fn (object $rol): bool => (bool) $rol->externo)) {
            $vedados = DB::table('permisos')
                ->where('protegido', true)
                ->orWhere('clave', 'like', 'identidad.%')
                ->pluck('clave')
                ->all();
            $efectivos = array_diff($efectivos, $vedados);
        }

        $efectivos = array_values(array_map('strval', $efectivos));
        sort($efectivos);

        return $efectivos;
    }
}
