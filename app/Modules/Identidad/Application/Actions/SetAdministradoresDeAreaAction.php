<?php

declare(strict_types=1);

namespace App\Modules\Identidad\Application\Actions;

use App\Models\User;
use App\Modules\Identidad\Application\Services\RegistroDeActividad;
use App\Modules\Identidad\Domain\Enums\ResultadoActividad;
use App\Modules\Identidad\Domain\Models\Area;
use App\Modules\Identidad\Events\PermisosCambiados;
use App\Shared\Auth\Actor;
use App\Shared\Exceptions\ReglaDeNegocioException;
use Illuminate\Support\Facades\DB;

/**
 * El administrador general nombra administradores por área (§5.2): cada área da de alta a su gente
 * y ajusta sus permisos sin esperar a una sola persona. Llega la lista completa de administradores del área.
 */
final readonly class SetAdministradoresDeAreaAction
{
    public function __construct(private RegistroDeActividad $actividad) {}

    /** @param  list<string>  $userUuids */
    public function execute(string $areaUuid, array $userUuids, Actor $actor): Area
    {
        return DB::transaction(function () use ($areaUuid, $userUuids, $actor): Area {
            $area = Area::query()->where('uuid', $areaUuid)->lockForUpdate()->firstOrFail();

            $nuevos = User::query()->whereIn('uuid', $userUuids)->get()->keyBy('id');
            if ($nuevos->count() !== count(array_unique($userUuids))) {
                throw new ReglaDeNegocioException('persona_inexistente', 'Una de las personas elegidas ya no existe. Recargá la pantalla.');
            }
            if ($nuevos->contains(fn (User $u): bool => ! $u->activo)) {
                throw new ReglaDeNegocioException('persona_sin_acceso', 'Una persona sin acceso no puede administrar un área.');
            }

            $actuales = DB::table('user_area_admin')->where('area_id', $area->id)->pluck('user_id')->map(fn (mixed $id): int => (int) $id)->all();
            $agregados = array_values(array_diff($nuevos->keys()->all(), $actuales));
            $quitados = array_values(array_diff($actuales, $nuevos->keys()->all()));

            if ($agregados === [] && $quitados === []) {
                return $area;
            }

            DB::table('user_area_admin')->where('area_id', $area->id)->whereIn('user_id', $quitados)->delete();
            foreach ($agregados as $userId) {
                DB::table('user_area_admin')->insert(['user_id' => $userId, 'area_id' => $area->id, 'created_by' => $actor->userId(), 'created_at' => now()]);
            }

            $nombres = fn (array $ids): array => User::query()->whereIn('id', $ids)->orderBy('name')->pluck('name')->all();
            $this->actividad->registrar('identidad.administradores_de_area', ResultadoActividad::Ok, $actor->userId(), $actor->origen, $actor->sucursalId, 'area', $area->uuid, [
                'area' => $area->nombre,
                'agregados' => $nombres($agregados),
                'quitados' => $nombres($quitados),
            ]);
            event(new PermisosCambiados('administradores_de_area'));

            return $area;
        });
    }
}
