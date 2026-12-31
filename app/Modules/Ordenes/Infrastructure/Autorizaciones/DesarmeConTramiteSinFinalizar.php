<?php

declare(strict_types=1);

namespace App\Modules\Ordenes\Infrastructure\Autorizaciones;

use App\Modules\Identidad\Contracts\AutorizacionResuelta;
use App\Modules\Identidad\Contracts\ManejadorDeAutorizacion;
use App\Modules\Ordenes\Application\Actions\PedirDesarmeAction;
use App\Modules\Ordenes\Application\Services\Encaminamiento;
use App\Modules\Ordenes\Application\Services\HistoriaDeLaOrden;
use App\Modules\Ordenes\Domain\Enums\EstadoOrden;
use App\Modules\Ordenes\Domain\Models\OrdenDesarme;
use App\Modules\Tramites\Contracts\TramitesPermiso;

/**
 * §6.3: desarmar una pieza con documentación cuyo trámite no está finalizado queda «registrado como excepción» con la
 * autorización del supervisor. Aprobada, la orden sale al predio; rechazada, queda rechazada. No se desactiva.
 */
final readonly class DesarmeConTramiteSinFinalizar implements ManejadorDeAutorizacion
{
    public function __construct(
        private Encaminamiento $encaminamiento,
        private HistoriaDeLaOrden $historia,
    ) {}

    public function tipo(): string
    {
        return PedirDesarmeAction::TIPO_TRAMITE;
    }

    public function nombre(): string
    {
        return 'Desarmar una pieza con el trámite sin finalizar';
    }

    public function permisoQueAutoriza(): TramitesPermiso
    {
        return TramitesPermiso::AutorizarExcepcion;
    }

    public function sePuedeDesactivar(): bool
    {
        return false;
    }

    public function alAprobar(AutorizacionResuelta $autorizacion): void
    {
        $orden = $this->esperando($autorizacion);
        if ($orden === null) {
            return;
        }

        $hacia = $this->encaminamiento->seDesarmaAhi($orden->ubicacion_id, $orden->area) ? EstadoOrden::Pedida : EstadoOrden::EsperandoAuto;
        $this->historia->pasar($orden, $hacia, $autorizacion->actor->userId(), ['autorizacion_tramite_id' => $autorizacion->id], 'Excepción del trámite autorizada');
    }

    public function alRechazar(AutorizacionResuelta $autorizacion): void
    {
        $orden = $this->esperando($autorizacion);
        if ($orden === null) {
            return;
        }

        $this->historia->pasar($orden, EstadoOrden::Rechazada, $autorizacion->actor->userId(), [
            'autorizacion_tramite_id' => $autorizacion->id,
            'rechazada_at' => now(),
        ], 'No se autorizó desarmar con el trámite sin finalizar'.($autorizacion->motivoResolucion === null ? '' : ': '.$autorizacion->motivoResolucion));
    }

    private function esperando(AutorizacionResuelta $autorizacion): ?OrdenDesarme
    {
        return OrdenDesarme::query()->whereKey($autorizacion->sujeto->id)
            ->where('estado', EstadoOrden::EsperandoAutorizacion->value)->lockForUpdate()->first();
    }
}
