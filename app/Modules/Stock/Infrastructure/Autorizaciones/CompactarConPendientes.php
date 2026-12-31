<?php

declare(strict_types=1);

namespace App\Modules\Stock\Infrastructure\Autorizaciones;

use App\Modules\Casos\Contracts\BajaRegistral;
use App\Modules\Casos\Contracts\CasoBloqueos;
use App\Modules\Identidad\Contracts\AutorizacionResuelta;
use App\Modules\Identidad\Contracts\ManejadorDeAutorizacion;
use App\Modules\Stock\Application\Actions\MarcarParaCompactarAction;
use App\Modules\Stock\Contracts\StockPermiso;
use App\Modules\Stock\Domain\Enums\EstadoCompactacion;
use App\Modules\Stock\Domain\Models\Compactacion;
use App\Modules\Stock\Events\VehiculoMarcadoParaCompactar;
use App\Shared\Exceptions\ReglaDeNegocioException;
use Carbon\CarbonImmutable;

/**
 * §6.4 y §6.5: marcar para compactar un vehículo con el trámite de sus piezas sin finalizar, con piezas puestas que
 * estén señadas o comprometidas, o con órdenes de desarme abiertas, pasa por un superior. Aprobada, el vehículo queda
 * listo para compactar; rechazada, la marca no vale y se puede volver a pedir. No se desactiva: «nunca se compacta algo
 * que un cliente ya pagó», y la base no admite la marca con pendientes sin su autorización (`chk_compactacion_pendientes`).
 */
final readonly class CompactarConPendientes implements ManejadorDeAutorizacion
{
    public function __construct(
        private BajaRegistral $bajas,
        private CasoBloqueos $bloqueos,
    ) {}

    public function tipo(): string
    {
        return MarcarParaCompactarAction::TIPO;
    }

    public function nombre(): string
    {
        return 'Compactar un vehículo con algo pendiente';
    }

    public function permisoQueAutoriza(): StockPermiso
    {
        return StockPermiso::AutorizarCompactacion;
    }

    public function sePuedeDesactivar(): bool
    {
        return false;
    }

    public function alAprobar(AutorizacionResuelta $autorizacion): void
    {
        $compactacion = $this->esperando($autorizacion);
        if ($compactacion === null) {
            return;
        }
        if ($autorizacion->id === null) {
            throw new ReglaDeNegocioException('compactacion_sin_autorizacion', 'Compactar un vehículo con algo pendiente necesita la autorización de un superior.');
        }
        // Pudo pasar tiempo desde el pedido: el vehículo tiene que seguir dado de baja y sin anular.
        if ($this->bajas->dadosDeBaja([$compactacion->caso_id]) === [] || $this->bloqueos->estaAnulado($compactacion->caso_id)) {
            throw new ReglaDeNegocioException('vehiculo_sin_baja', 'Ese vehículo ya no figura dado de baja: no se puede compactar. Rechazá el pedido.');
        }

        $compactacion->forceFill([
            'estado' => EstadoCompactacion::Marcada,
            'autorizacion_id' => $autorizacion->id,
            'marcada_at' => CarbonImmutable::now(),
            'marcada_por' => $autorizacion->solicitadaPor,
            'updated_by' => $autorizacion->actor->userId(),
        ])->save();

        event(new VehiculoMarcadoParaCompactar($compactacion->id, $compactacion->uuid, $compactacion->caso_id, $compactacion->estructura_id, $autorizacion->actor->userId()));
    }

    public function alRechazar(AutorizacionResuelta $autorizacion): void
    {
        $this->esperando($autorizacion)?->forceFill([
            'estado' => EstadoCompactacion::NoAutorizada,
            'autorizacion_id' => $autorizacion->id,
            'motivo_no_autorizada' => $autorizacion->motivoResolucion,
            'updated_by' => $autorizacion->actor->userId(),
        ])->save();
    }

    private function esperando(AutorizacionResuelta $autorizacion): ?Compactacion
    {
        return Compactacion::query()->whereKey($autorizacion->sujeto->id)
            ->where('estado', EstadoCompactacion::EsperandoAutorizacion->value)->lockForUpdate()->first();
    }
}
