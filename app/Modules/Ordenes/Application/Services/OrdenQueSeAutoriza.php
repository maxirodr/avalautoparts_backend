<?php

declare(strict_types=1);

namespace App\Modules\Ordenes\Application\Services;

use App\Modules\Identidad\Contracts\Autorizaciones;
use App\Modules\Identidad\Contracts\PermisoResolver;
use App\Modules\Ordenes\Application\Actions\PedirDesarmeAction;
use App\Modules\Ordenes\Application\Actions\RechazarOrdenAction;
use App\Modules\Ordenes\Contracts\OrdenesPermiso;
use App\Modules\Ordenes\Domain\Models\OrdenDesarme;
use App\Modules\Stock\Contracts\StockPermiso;
use App\Modules\Tramites\Contracts\TramitesPermiso;
use App\Shared\Auth\Actor;
use App\Shared\Permisos\PermisoDelModulo;

/**
 * El pedido de autorización lleva a la orden (§6.5, E2-IDE-01): quien tiene que resolver un pedido que espera sobre
 * una orden la puede abrir para decidir, aunque no vea las órdenes de todos. Solo esa orden y solo mientras el pedido
 * espera: resuelto, vuelve a valer el alcance de siempre.
 */
final readonly class OrdenQueSeAutoriza
{
    public function __construct(
        private Autorizaciones $autorizaciones,
        private PermisoResolver $permisos,
    ) {}

    /**
     * Quién autoriza cada pedido que nace de una orden: los mismos casilleros que declaran sus manejadores.
     *
     * @return array<string, PermisoDelModulo>
     */
    public static function quienAutoriza(): array
    {
        return [
            Prioridad::TIPO => OrdenesPermiso::AutorizarPrioridad,
            PedirDesarmeAction::TIPO_TRAMITE => TramitesPermiso::AutorizarExcepcion,
            RechazarOrdenAction::TIPO_AJUSTE => StockPermiso::AprobarAjuste,
        ];
    }

    public function laPuedeAbrir(OrdenDesarme $orden, Actor $actor): bool
    {
        $permisos = self::quienAutoriza();
        foreach ($this->autorizaciones->pendientesSobre(PedirDesarmeAction::SUJETO, [$orden->id])[$orden->id] ?? [] as $pendiente) {
            $permiso = $permisos[$pendiente->tipo] ?? null;
            if ($permiso !== null && $this->permisos->tiene($actor->userId(), $permiso)) {
                return true;
            }
        }

        return false;
    }
}
