<?php

declare(strict_types=1);

namespace App\Modules\Ordenes\Infrastructure\Autorizaciones;

use App\Modules\Identidad\Contracts\AutorizacionResuelta;
use App\Modules\Identidad\Contracts\ManejadorDeAutorizacion;
use App\Modules\Ordenes\Application\Services\Prioridad;
use App\Modules\Ordenes\Contracts\OrdenesPermiso;
use App\Modules\Ordenes\Domain\Enums\EstadoOrden;
use App\Modules\Ordenes\Domain\Enums\PrioridadOrden;
use App\Modules\Ordenes\Domain\Models\OrdenDesarme;

/**
 * §6.5: «cliente esperando» tiene un límite por vendedor y pasarlo requiere la autorización de un superior. Mientras
 * se decide, la orden ya está en el predio como normal; aprobada, sube. Siempre se pide (D-153): no se desactiva.
 */
final readonly class PrioridadSobreElLimite implements ManejadorDeAutorizacion
{
    public function tipo(): string
    {
        return Prioridad::TIPO;
    }

    public function nombre(): string
    {
        return 'Marcar «cliente esperando» por encima del límite';
    }

    public function permisoQueAutoriza(): OrdenesPermiso
    {
        return OrdenesPermiso::AutorizarPrioridad;
    }

    public function sePuedeDesactivar(): bool
    {
        return false;
    }

    public function alAprobar(AutorizacionResuelta $autorizacion): void
    {
        OrdenDesarme::query()->whereKey($autorizacion->sujeto->id)
            ->whereIn('estado', EstadoOrden::abiertas())
            ->update([
                'prioridad' => PrioridadOrden::ClienteEsperando->value,
                'autorizacion_prioridad_id' => $autorizacion->id,
                'updated_by' => $autorizacion->actor->userId(),
                'updated_at' => now(),
            ]);
    }

    public function alRechazar(AutorizacionResuelta $autorizacion): void {}
}
