<?php

declare(strict_types=1);

namespace App\Modules\Casos\Infrastructure\Autorizaciones;

use App\Modules\Casos\Application\Actions\AnularCasoAction;
use App\Modules\Casos\Application\Actions\PedirAnulacionAction;
use App\Modules\Casos\Contracts\CasosPermiso;
use App\Modules\Identidad\Contracts\AutorizacionResuelta;
use App\Modules\Identidad\Contracts\ManejadorDeAutorizacion;

/** §6.1: un caso se anula "con su motivo y la autorización de quien corresponda". Por eso no se puede desactivar. */
final readonly class AnulacionDeCaso implements ManejadorDeAutorizacion
{
    public function __construct(private AnularCasoAction $anular) {}

    public function tipo(): string
    {
        return PedirAnulacionAction::TIPO;
    }

    public function nombre(): string
    {
        return 'Anular un caso';
    }

    public function permisoQueAutoriza(): CasosPermiso
    {
        return CasosPermiso::AutorizarAnulacion;
    }

    public function sePuedeDesactivar(): bool
    {
        return false;
    }

    /** Si entre el pedido y la aprobación el caso se cerró, el cambio de estado lanza y el pedido sigue pendiente. */
    public function alAprobar(AutorizacionResuelta $autorizacion): void
    {
        $this->anular->execute(
            $autorizacion->sujeto->id,
            $autorizacion->motivoSolicitud,
            $autorizacion->solicitadaPor,
            $autorizacion->actor->userId(),
            $autorizacion->id,
        );
    }

    public function alRechazar(AutorizacionResuelta $autorizacion): void {}
}
