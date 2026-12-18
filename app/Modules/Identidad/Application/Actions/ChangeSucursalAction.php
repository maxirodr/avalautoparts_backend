<?php

declare(strict_types=1);

namespace App\Modules\Identidad\Application\Actions;

use App\Modules\Identidad\Application\Queries\SucursalesPermitidas;
use App\Modules\Identidad\Application\Services\RegistroDeActividad;
use App\Modules\Identidad\Domain\Enums\ResultadoActividad;
use App\Modules\Predio\Contracts\UbicacionResumen;
use App\Shared\Auth\Actor;
use App\Shared\Exceptions\ReglaDeNegocioException;

/** Cambiar de sucursal sin volver a entrar (C.0). No amplía permisos: es el contexto de trabajo. */
final readonly class ChangeSucursalAction
{
    public function __construct(
        private SucursalesPermitidas $sucursales,
        private RegistroDeActividad $actividad,
    ) {}

    public function execute(string $sucursalUuid, Actor $actor): UbicacionResumen
    {
        $sucursal = $this->sucursales->permitida($actor->userId(), $sucursalUuid)
            ?? throw new ReglaDeNegocioException('sucursal_no_permitida', 'No tenés acceso a esa sucursal. Elegí una de las tuyas.');

        $this->actividad->registrar('auth.cambio_sucursal', ResultadoActividad::Ok, $actor->userId(), $actor->origen, $sucursal->id);

        return $sucursal;
    }
}
