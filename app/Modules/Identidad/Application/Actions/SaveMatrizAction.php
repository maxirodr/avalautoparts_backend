<?php

declare(strict_types=1);

namespace App\Modules\Identidad\Application\Actions;

use App\Modules\Identidad\Application\Data\CambioDeRolData;
use App\Modules\Identidad\Application\Services\AdministracionDePersonas;
use App\Modules\Identidad\Application\Services\AdministradorGeneralVigente;
use App\Modules\Identidad\Application\Services\PermisosDelActor;
use App\Modules\Identidad\Application\Services\RegistroDeActividad;
use App\Modules\Identidad\Domain\AlcanceDeAdministracion;
use App\Modules\Identidad\Domain\Enums\ResultadoActividad;
use App\Modules\Identidad\Domain\Models\Permiso;
use App\Modules\Identidad\Domain\Models\Rol;
use App\Modules\Identidad\Events\PermisosCambiados;
use App\Shared\Auth\Actor;
use App\Shared\Exceptions\ReglaDeNegocioException;
use App\Shared\Permisos\TipoPermiso;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;

/**
 * "Guardar los cambios" del panel de permisos (§5.2): todas las columnas tocadas en una sola operación.
 * Así transferir un permiso protegido de un rol a otro es tildar y destildar, sin quedar a medias.
 */
final readonly class SaveMatrizAction
{
    public function __construct(
        private PermisosDelActor $actorPuede,
        private AdministracionDePersonas $administracion,
        private AdministradorGeneralVigente $administradorGeneral,
        private RegistroDeActividad $actividad,
    ) {}

    /**
     * @param  list<CambioDeRolData>  $cambios
     */
    public function execute(array $cambios, Actor $actor): void
    {
        DB::transaction(function () use ($cambios, $actor): void {
            $permisos = Permiso::query()->where('obsoleto', false)->get()->keyBy('clave');
            $alcance = $this->administracion->alcance($actor);

            foreach ($cambios as $cambio) {
                $rol = Rol::query()->where('uuid', $cambio->rolUuid)->lockForUpdate()->first();
                // Un rol de otra área responde igual que uno que no existe (seguridad.md §3).
                if ($rol === null || ! $alcance->veRol($rol->area_id)) {
                    throw new ReglaDeNegocioException('rol_inexistente', 'Uno de los roles ya no existe. Recargá el panel.');
                }

                $nuevos = [];
                foreach (array_unique($cambio->permisos) as $clave) {
                    $nuevos[$clave] = $permisos->get($clave)
                        ?? throw new ReglaDeNegocioException('permiso_inexistente', 'Uno de los permisos ya no existe. Recargá el panel.');
                }

                $actuales = array_values(array_map(strval(...), $rol->permisos()->pluck('clave')->all()));
                if ($alcance->matrizPorArea()) {
                    $nuevos = $this->conLoQueNoVe($rol, $nuevos, $actuales, $permisos->all(), $alcance);
                }
                $agregados = array_values(array_diff(array_keys($nuevos), $actuales));
                $quitados = array_values(array_diff($actuales, array_keys($nuevos)));

                if ($agregados === [] && $quitados === []) {
                    continue;
                }

                if (! $alcance->editaRol($rol->id, $rol->area_id, $rol->fijo)) {
                    throw new AuthorizationException("No podés cambiar los permisos de «{$rol->nombre}».");
                }
                $this->validar($rol, $agregados, $quitados, $permisos->all(), $actor);

                $rol->permisos()->sync(array_fill_keys(
                    array_map(fn (Permiso $p): int => $p->id, array_values($nuevos)),
                    ['created_by' => $actor->userId()],
                ));

                $this->actividad->registrar('identidad.matriz_cambiada', ResultadoActividad::Ok, $actor->userId(), $actor->origen, $actor->sucursalId, 'rol', $rol->uuid, [
                    'rol' => $rol->nombre,
                    'agregados' => $agregados,
                    'quitados' => $quitados,
                ]);
            }

            $this->administradorGeneral->verificar();
            event(new PermisosCambiados('matriz'));
        });
    }

    /**
     * El administrador de un área solo ve lo de sus áreas: lo que el rol tiene de otras queda como está, y
     * tildar algo que no administra no se puede (sin escalamiento, ADR-004 §5).
     *
     * @param  array<string, Permiso>  $nuevos
     * @param  list<string>  $actuales
     * @param  array<string, Permiso>  $permisos
     * @return array<string, Permiso>
     */
    private function conLoQueNoVe(Rol $rol, array $nuevos, array $actuales, array $permisos, AlcanceDeAdministracion $alcance): array
    {
        $ve = fn (Permiso $p): bool => $alcance->vePermisoEnLaMatriz($p->clave, $p->area_id, $p->protegido);

        foreach ($nuevos as $clave => $permiso) {
            if (! $ve($permiso) && ! in_array($clave, $actuales, true)) {
                throw new AuthorizationException("No podés darle «{$permiso->descripcion}» a «{$rol->nombre}»: no es de un área que administrás.");
            }
        }

        foreach ($actuales as $clave) {
            if (isset($permisos[$clave]) && ! $ve($permisos[$clave])) {
                $nuevos[$clave] = $permisos[$clave];
            }
        }

        return $nuevos;
    }

    /**
     * @param  list<string>  $agregados
     * @param  list<string>  $quitados
     * @param  array<string, Permiso>  $permisos
     */
    private function validar(Rol $rol, array $agregados, array $quitados, array $permisos, Actor $actor): void
    {
        $tocados = array_map(fn (string $clave): ?Permiso => $permisos[$clave] ?? null, [...$agregados, ...$quitados]);

        foreach ($tocados as $permiso) {
            if ($permiso !== null && $permiso->protegido && ! $this->actorPuede->puedeTocarProtegidos($actor)) {
                throw new AuthorizationException('Solo el administrador general cambia los permisos protegidos.');
            }
        }

        foreach ($agregados as $clave) {
            $permiso = $permisos[$clave];

            if ($rol->solo_lectura && $permiso->tipo === TipoPermiso::Escritura) {
                throw new ReglaDeNegocioException('rol_solo_lectura', "«{$rol->nombre}» es de solo lectura: no puede tener «{$permiso->descripcion}».");
            }

            if ($rol->externo && ($permiso->protegido || $permiso->esDeAdministracion())) {
                throw new ReglaDeNegocioException('rol_externo', "Un colaborador externo no puede tener «{$permiso->descripcion}».");
            }
        }
    }
}
