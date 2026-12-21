<?php

declare(strict_types=1);

namespace App\Modules\Identidad\Application\Queries;

use App\Models\User;
use App\Modules\Identidad\Domain\AlcanceDeAdministracion;
use App\Modules\Predio\Contracts\Ubicaciones;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

/**
 * El listado de Usuarios (C.11): quién tiene qué rol y en qué sucursal, con su último ingreso.
 * Solo las personas al alcance de quien mira (un administrador de área ve a la gente de sus áreas).
 */
final readonly class PersonasQuery
{
    public const string CON_ACCESO = 'con_acceso';

    public const string SIN_ACCESO = 'sin_acceso';

    public function __construct(private Ubicaciones $ubicaciones) {}

    /**
     * @param  array{estado?: string|null, sucursal?: string|null, area?: string|null, rol?: string|null, buscar?: string|null}  $filtros
     * @return LengthAwarePaginator<int, User>
     */
    public function listar(AlcanceDeAdministracion $alcance, array $filtros, int $porPagina): LengthAwarePaginator
    {
        $query = $this->alcance($alcance)->with(['roles:id,uuid,nombre', 'area:id,uuid,nombre']);

        match ($filtros['estado'] ?? null) {
            self::CON_ACCESO => $query->where('activo', true),
            self::SIN_ACCESO => $query->where('activo', false),
            default => null,
        };

        if (($sucursal = $filtros['sucursal'] ?? null) !== null) {
            $ubicacion = $this->ubicaciones->porUuid($sucursal);
            $ubicacionId = $ubicacion === null ? 0 : $ubicacion->id;
            $query->whereIn('id', DB::table('user_ubicacion')->where('ubicacion_id', $ubicacionId)->select('user_id'));
        }
        if (($area = $filtros['area'] ?? null) !== null) {
            $query->whereIn('area_id', DB::table('areas')->where('uuid', $area)->select('id'));
        }
        if (($rol = $filtros['rol'] ?? null) !== null) {
            $query->whereHas('roles', fn (Builder $q) => $q->where('roles.uuid', $rol));
        }
        if (($buscar = trim((string) ($filtros['buscar'] ?? ''))) !== '') {
            $like = '%'.addcslashes($buscar, '%_\\').'%';
            $query->where(fn (Builder $q) => $q->where('name', 'like', $like)->orWhere('usuario', 'like', $like)->orWhere('email', 'like', $like));
        }

        return $query->orderBy('name')->paginate($porPagina);
    }

    /**
     * Los números del costado: con acceso, sin acceso, todas y por sucursal (todas las asignadas, igual que el filtro).
     *
     * @return array<string, mixed>
     */
    public function resumen(AlcanceDeAdministracion $alcance): array
    {
        $ids = $this->alcance($alcance)->pluck('activo', 'id');
        $porSucursal = DB::table('user_ubicacion')->whereIn('user_id', $ids->keys())
            ->selectRaw('ubicacion_id, count(*) as personas')->groupBy('ubicacion_id')->pluck('personas', 'ubicacion_id');

        return [
            'con_acceso' => $ids->filter()->count(),
            'sin_acceso' => $ids->reject(fn (mixed $activo): bool => (bool) $activo)->count(),
            'todas' => $ids->count(),
            'por_sucursal' => array_map(fn ($u): array => [
                'uuid' => $u->uuid, 'nombre' => $u->nombre, 'personas' => (int) ($porSucursal[$u->id] ?? 0),
            ], $this->ubicaciones->propiasActivas()),
        ];
    }

    /** @return list<array{uuid: string, nombre: string}> */
    public function sucursalesDe(int $userId): array
    {
        return array_values(DB::table('user_ubicacion')->where('user_id', $userId)->orderByDesc('principal')->pluck('ubicacion_id')
            ->map(fn (mixed $id): ?array => ($u = $this->ubicaciones->porId((int) $id)) === null ? null : ['uuid' => $u->uuid, 'nombre' => $u->nombre])
            ->filter()->all());
    }

    /** @return Builder<User> */
    private function alcance(AlcanceDeAdministracion $alcance): Builder
    {
        $query = User::query();

        if ($alcance->soloPorArea()) {
            $query->whereIn('area_id', $alcance->areaIds);
        }

        return $query;
    }
}
