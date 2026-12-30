<?php

declare(strict_types=1);

namespace App\Modules\Ordenes\Application\Services;

use App\Modules\Ordenes\Contracts\OrdenesPermiso;
use App\Modules\Ordenes\Domain\Models\ConsultaBuscador;
use App\Modules\Ordenes\Domain\Models\OrdenDesarme;
use App\Shared\Auth\Actor;
use Illuminate\Database\Eloquent\Builder;

/**
 * Qué órdenes y consultas puede ver cada persona (§6.5): el supervisor todas; el vendedor las suyas; el buscador y
 * el desarmador las de la ubicación donde trabajan hoy (la sucursal de su sesión) y las que les dirigieron.
 * Lo que queda afuera responde igual que lo que no existe (404).
 */
final readonly class Alcance
{
    /** @return Builder<OrdenDesarme> */
    public function ordenes(Actor $actor): Builder
    {
        $query = OrdenDesarme::query();
        if ($this->puede($actor, OrdenesPermiso::VerTodas)) {
            return $query;
        }

        $yo = $actor->userId();
        $propias = $this->puede($actor, OrdenesPermiso::VerPropias);
        $trabaja = $this->puede($actor, OrdenesPermiso::Trabajar) || $this->puede($actor, OrdenesPermiso::Rechazar);

        return $query->where(function (Builder $q) use ($actor, $yo, $propias, $trabaja): void {
            $q->whereRaw('1 = 0');
            if ($propias) {
                $q->orWhere('vendedor_id', $yo);
            }
            if ($trabaja) {
                $q->orWhere('asignada_a', $yo)->orWhere('dirigida_a', $yo);
                if ($actor->sucursalId !== null) {
                    $q->orWhere(fn (Builder $w) => $w->whereNull('dirigida_a')->where('ubicacion_id', $actor->sucursalId));
                }
            }
        });
    }

    /** @return Builder<ConsultaBuscador> */
    public function consultas(Actor $actor): Builder
    {
        $query = ConsultaBuscador::query();
        if ($this->puede($actor, OrdenesPermiso::VerTodas)) {
            return $query;
        }

        $yo = $actor->userId();
        $propias = $this->puede($actor, OrdenesPermiso::Consultar);
        $responde = $this->puede($actor, OrdenesPermiso::ResponderConsulta);

        return $query->where(function (Builder $q) use ($actor, $yo, $propias, $responde): void {
            $q->whereRaw('1 = 0');
            if ($propias) {
                $q->orWhere('vendedor_id', $yo);
            }
            if ($responde) {
                $q->orWhere('buscador_id', $yo);
                if ($actor->sucursalId !== null) {
                    $q->orWhere('ubicacion_id', $actor->sucursalId);
                }
            }
        });
    }

    public function puede(Actor $actor, OrdenesPermiso $permiso): bool
    {
        return $actor->user->can($permiso->value);
    }
}
