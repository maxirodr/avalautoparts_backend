<?php

declare(strict_types=1);

namespace App\Modules\Identidad\Application\Actions;

use App\Models\User;
use App\Modules\Identidad\Application\Data\CredencialesData;
use App\Modules\Identidad\Application\Queries\SucursalesPermitidas;
use App\Modules\Identidad\Application\Services\RegistroDeActividad;
use App\Modules\Identidad\Domain\Enums\ResultadoActividad;
use App\Modules\Identidad\Domain\Exceptions\CredencialesInvalidas;
use App\Modules\Predio\Contracts\UbicacionResumen;
use App\Shared\Auth\Origen;
use App\Shared\Exceptions\ReglaDeNegocioException;
use Illuminate\Support\Facades\Hash;

/**
 * Entrar con usuario (o correo), contraseña y sucursal (C.0). Verifica y registra el intento;
 * abrir la sesión (cookie) es del controller.
 */
final readonly class AuthenticateUserAction
{
    public function __construct(
        private SucursalesPermitidas $sucursales,
        private RegistroDeActividad $actividad,
    ) {}

    /** @return array{0: User, 1: UbicacionResumen} */
    public function execute(CredencialesData $data, Origen $origen): array
    {
        $identificador = mb_strtolower(trim($data->usuario));
        $user = User::query()
            ->where('usuario', $identificador)
            ->orWhere('email', $identificador)
            ->first();

        if ($user === null || ! $user->activo || ! Hash::check($data->password, $user->password)) {
            $this->actividad->registrar('auth.login', ResultadoActividad::Denegado, $user?->id, $origen, detalle: ['motivo' => 'credenciales']);

            throw new CredencialesInvalidas;
        }

        $sucursal = $this->sucursales->permitida($user->id, $data->sucursalUuid);

        if ($sucursal === null) {
            $this->actividad->registrar('auth.login', ResultadoActividad::Denegado, $user->id, $origen, detalle: ['motivo' => 'sucursal']);

            throw new ReglaDeNegocioException('sucursal_no_permitida', 'No tenés acceso a esa sucursal. Elegí una de las tuyas.');
        }

        $user->forceFill(['ultimo_acceso_at' => now()])->save();
        $this->actividad->registrar('auth.login', ResultadoActividad::Ok, $user->id, $origen, $sucursal->id);

        return [$user, $sucursal];
    }
}
