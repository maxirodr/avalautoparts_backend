<?php

declare(strict_types=1);

namespace App\Modules\Identidad\Application\Services;

use App\Models\User;
use App\Modules\Identidad\Domain\Models\Area;
use App\Modules\Predio\Contracts\Ubicaciones;
use App\Shared\Exceptions\ReglaDeNegocioException;
use Illuminate\Support\Facades\DB;

/**
 * Lo que comparten el alta y la edición de una persona: su área, sus sucursales ("quién tiene qué rol
 * y en qué sucursal", C.11) y la foto de antes y después para el registro de actividad (sin contraseña).
 */
final readonly class FichaDePersona
{
    public function __construct(private Ubicaciones $ubicaciones) {}

    public function area(?string $areaUuid): ?Area
    {
        if ($areaUuid === null) {
            return null;
        }

        return Area::query()->where('uuid', $areaUuid)->where('activo', true)->first()
            ?? throw new ReglaDeNegocioException('area_inexistente', 'Esa área ya no existe. Recargá la pantalla.');
    }

    /**
     * @param  list<string>  $sucursalUuids
     * @return list<int>
     */
    public function sucursales(array $sucursalUuids): array
    {
        $propias = [];
        foreach ($this->ubicaciones->propiasActivas() as $ubicacion) {
            $propias[$ubicacion->uuid] = $ubicacion->id;
        }

        return array_map(
            static fn (string $uuid): int => $propias[$uuid]
                ?? throw new ReglaDeNegocioException('sucursal_inexistente', 'Una de las sucursales elegidas no existe. Recargá la pantalla.'),
            array_values(array_unique($sucursalUuids)),
        );
    }

    /** @param  list<int>  $ubicacionIds  la primera queda como principal */
    public function asignarSucursales(int $userId, array $ubicacionIds): void
    {
        DB::table('user_ubicacion')->where('user_id', $userId)->delete();

        foreach ($ubicacionIds as $i => $ubicacionId) {
            DB::table('user_ubicacion')->insert([
                'user_id' => $userId, 'ubicacion_id' => $ubicacionId, 'principal' => $i === 0, 'created_at' => now(),
            ]);
        }
    }

    /** @return array<string, mixed> */
    public function foto(User $user): array
    {
        $user->loadMissing('roles');
        $sucursales = DB::table('user_ubicacion')->where('user_id', $user->id)->orderByDesc('principal')->pluck('ubicacion_id')
            ->map(fn (mixed $id): ?string => $this->ubicaciones->porId((int) $id)?->nombre)->filter()->values()->all();

        return [
            'nombre' => $user->name,
            'usuario' => $user->usuario,
            'email' => $user->email,
            'area' => $user->area_id === null ? null : Area::query()->whereKey($user->area_id)->value('nombre'),
            'activo' => $user->activo,
            'roles' => $user->roles->pluck('nombre')->sort()->values()->all(),
            'sucursales' => $sucursales,
        ];
    }
}
