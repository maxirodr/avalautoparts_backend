<?php

declare(strict_types=1);

namespace App\Modules\Identidad\Application\Actions;

use App\Modules\Identidad\Application\Services\RegistroDeActividad;
use App\Modules\Identidad\Contracts\DirectorioDePersonas;
use App\Modules\Identidad\Contracts\IdentidadPermiso;
use App\Modules\Identidad\Domain\Enums\ResultadoActividad;
use App\Modules\Identidad\Domain\HorarioDeAcceso;
use App\Modules\Identidad\Domain\Models\Rol;
use App\Modules\Identidad\Events\PermisosCambiados;
use App\Shared\Auth\Actor;
use App\Shared\Exceptions\RequiereConfirmacion;
use Illuminate\Support\Facades\DB;

/**
 * El horario de acceso de un perfil (§5.2): cualquier horario (`null`) o una o más franjas.
 * Si ningún administrador general queda pudiendo entrar a cualquier hora, pide confirmarlo: es decisión del
 * cliente, pero nunca pasa sin que se entere.
 */
final readonly class SetFranjaDeRolAction
{
    public const string CONFIRMACION = 'administrador_general_con_horario';

    public function __construct(
        private DirectorioDePersonas $directorio,
        private RegistroDeActividad $actividad,
    ) {}

    /** @param  list<array{dias: list<int>, desde: string, hasta: string}>|null  $franjas */
    public function execute(string $rolUuid, ?array $franjas, bool $confirmado, Actor $actor): void
    {
        DB::transaction(function () use ($rolUuid, $franjas, $confirmado, $actor): void {
            $rol = Rol::query()->where('uuid', $rolUuid)->lockForUpdate()->firstOrFail();
            $antes = $rol->franja_acceso;

            if ($antes === $franjas) {
                return;
            }

            $habiaSinHorario = $this->hayAdministradorSinHorario();
            $rol->franja_acceso = $franjas;
            $rol->updated_by = $actor->userId();
            $rol->save();

            if (! $confirmado && $habiaSinHorario && ! $this->hayAdministradorSinHorario()) {
                throw new RequiereConfirmacion(
                    self::CONFIRMACION,
                    'Con este horario, ningún administrador general va a poder entrar a cualquier hora: fuera de su franja nadie va a poder cambiar usuarios ni permisos. ¿Lo guardás igual?',
                );
            }

            $this->actividad->registrar('identidad.franja_cambiada', ResultadoActividad::Ok, $actor->userId(), $actor->origen, $actor->sucursalId, 'rol', $rol->uuid, [
                'rol' => $rol->nombre,
                'antes' => HorarioDeAcceso::describir($antes),
                'despues' => HorarioDeAcceso::describir($franjas),
            ]);
            event(new PermisosCambiados('franja_cambiada'));
        });
    }

    /** Lee la base y no la cache: adentro de la transacción tiene que ver el cambio. */
    private function hayAdministradorSinHorario(): bool
    {
        $administradores = $this->directorio->conPermiso(IdentidadPermiso::AdministrarTodo->value);
        $rolesActivos = fn () => DB::table('rol_user')->join('roles', 'roles.id', '=', 'rol_user.rol_id')
            ->whereIn('rol_user.user_id', $administradores)->where('roles.activo', true);

        return $rolesActivos()->whereNull('roles.franja_acceso')->exists()
            || $rolesActivos()->distinct()->count('rol_user.user_id') < count($administradores);
    }
}
