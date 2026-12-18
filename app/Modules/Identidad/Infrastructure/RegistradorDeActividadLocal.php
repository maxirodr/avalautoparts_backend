<?php

declare(strict_types=1);

namespace App\Modules\Identidad\Infrastructure;

use App\Modules\Identidad\Application\Services\RegistroDeActividad;
use App\Modules\Identidad\Contracts\HechoDeActividad;
use App\Modules\Identidad\Contracts\RegistradorDeActividad;
use App\Modules\Identidad\Domain\Enums\ResultadoActividad;

final readonly class RegistradorDeActividadLocal implements RegistradorDeActividad
{
    public function __construct(private RegistroDeActividad $actividad) {}

    public function registrar(HechoDeActividad $hecho): void
    {
        $this->actividad->registrar(
            $hecho->accion,
            ResultadoActividad::from($hecho->resultado),
            $hecho->actor->userId(),
            $hecho->actor->origen,
            $hecho->actor->sucursalId,
            $hecho->entidad,
            $hecho->entidadUuid,
            ['descripcion' => $hecho->descripcion, ...$hecho->detalle],
            $hecho->excepcion,
        );
    }
}
