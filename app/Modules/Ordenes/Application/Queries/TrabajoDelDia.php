<?php

declare(strict_types=1);

namespace App\Modules\Ordenes\Application\Queries;

use App\Modules\Ordenes\Contracts\OrdenesPermiso;
use App\Modules\Ordenes\Domain\Enums\EstadoConsulta;
use App\Modules\Ordenes\Domain\Enums\EstadoOrden;
use App\Modules\Ordenes\Domain\Enums\PrioridadOrden;
use App\Modules\Ordenes\Domain\Models\ConsultaBuscador;
use App\Modules\Ordenes\Domain\Models\OrdenDesarme;
use App\Shared\Auth\Actor;
use App\Shared\Calendario\CalendarioHabil;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;

/**
 * «Mi trabajo de hoy» (C.5, celular): las consultas por responder y las órdenes por hacer en la ubicación donde trabaja
 * hoy, más las que le dirigieron a esa persona. Primero «cliente esperando», después por orden de llegada. Las de otra
 * persona puntual no aparecen; las que esperan autorización o el auto, tampoco (no se pueden hacer todavía).
 */
final readonly class TrabajoDelDia
{
    public function __construct(
        private Presentador $presentador,
        private PresentadorDeConsultas $consultas,
    ) {}

    /** @return array{consultas: list<array<string, mixed>>, ordenes: list<array<string, mixed>>, en_curso: list<array<string, mixed>>, cliente_esperando: int, terminadas_hoy: int} */
    public function de(Actor $actor): array
    {
        $yo = $actor->userId();
        $sucursal = $actor->sucursalId;
        $responde = $actor->user->can(OrdenesPermiso::ResponderConsulta->value);
        $trabaja = $actor->user->can(OrdenesPermiso::Trabajar->value);

        $consultas = ! $responde ? new EloquentCollection : ConsultaBuscador::query()
            ->where('estado', EstadoConsulta::Abierta->value)
            ->where(fn (Builder $q) => $q->where('buscador_id', $yo)->when($sucursal !== null, fn (Builder $w) => $w->orWhere('ubicacion_id', $sucursal)))
            ->orderBy('created_at')->orderBy('id')->get();

        $abiertas = ! $trabaja ? new EloquentCollection : OrdenDesarme::query()
            ->where(function (Builder $q) use ($yo, $sucursal): void {
                $q->where(fn (Builder $w) => $w->where('estado', EstadoOrden::Pedida->value)->where(
                    fn (Builder $d) => $d->where('dirigida_a', $yo)->when($sucursal !== null, fn (Builder $s) => $s->orWhere(fn (Builder $u) => $u->whereNull('dirigida_a')->where('ubicacion_id', $sucursal)))
                ))->orWhere(fn (Builder $w) => $w->where('estado', EstadoOrden::EnDesarme->value)->where('asignada_a', $yo));
            })
            ->orderByRaw('prioridad = ? desc', [PrioridadOrden::ClienteEsperando->value])
            ->orderBy('pedida_at')->orderBy('id')->get();

        [$enCurso, $porHacer] = $abiertas->partition(fn (OrdenDesarme $o): bool => $o->estado === EstadoOrden::EnDesarme);

        return [
            'consultas' => $this->consultas->consultas($consultas),
            'ordenes' => $this->presentador->ordenes(new EloquentCollection($porHacer->values()->all())),
            'en_curso' => $this->presentador->ordenes(new EloquentCollection($enCurso->values()->all())),
            'cliente_esperando' => $abiertas->where('prioridad', PrioridadOrden::ClienteEsperando)->count(),
            'terminadas_hoy' => OrdenDesarme::query()->where('estado', EstadoOrden::Lista->value)->where('asignada_a', $yo)
                ->where('lista_at', '>=', CarbonImmutable::now(CalendarioHabil::ZONA_HORARIA)->startOfDay()->utc())->count(),
        ];
    }
}
