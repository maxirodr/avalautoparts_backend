<?php

declare(strict_types=1);

namespace App\Modules\Tramites\Application\Queries;

use App\Modules\Casos\Contracts\DatosDeVehiculos;
use App\Modules\Tramites\Domain\Enums\CircuitoBaja;
use App\Modules\Tramites\Domain\Enums\ObleaEstado;
use App\Modules\Tramites\Domain\Enums\TipoOblea;
use App\Modules\Tramites\Domain\Enums\TramiteEstado;
use App\Modules\Tramites\Domain\Models\Oblea;
use App\Modules\Tramites\Domain\Models\Tramite;
use App\Modules\Tramites\Domain\Models\TramitePieza;
use App\Shared\Obleas\NumeroOblea;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;

/** Las obleas por su número (§6.3): las disponibles, las que se usaron en cada baja y las que el depósito puede pegar. */
final readonly class ObleasQuery
{
    public function __construct(private DatosDeVehiculos $vehiculos) {}

    /** @return LengthAwarePaginator<int, Oblea> */
    public function listar(?ObleaEstado $estado, ?TipoOblea $tipo, ?string $buscar, ?string $tramiteUuid, int $porPagina): LengthAwarePaginator
    {
        return Oblea::query()
            ->when($estado, static fn (Builder $q): Builder => $q->where('estado', $estado))
            ->when($tipo, static fn (Builder $q): Builder => $q->where('tipo', $tipo))
            ->when($buscar, static fn (Builder $q): Builder => $q->where('numero_sin_ceros', NumeroOblea::identidadDeLectura((string) $buscar)))
            ->when($tramiteUuid, static fn (Builder $q): Builder => $q->whereIn('tramite_id', Tramite::query()->where('uuid', $tramiteUuid)->select('id')))
            ->orderBy('numero_sin_ceros')->paginate($porPagina);
    }

    /**
     * Las que ya tienen su pieza y todavía no se pegaron, cuando el trámite lo habilita (§6.4): en el 04D, con la
     * aprobación, que trae el segundo juego; en el IPV, apenas se asignan del stock propio.
     *
     * @return LengthAwarePaginator<int, Oblea>
     */
    public function paraPegar(int $porPagina): LengthAwarePaginator
    {
        return Oblea::query()->where('estado', ObleaEstado::Asignada)->whereNull('pegada_at')->whereNull('perdida_at')
            ->whereIn('tramite_id', Tramite::query()->whereNull('caso_anulado_at')
                ->where(static fn (Builder $q): Builder => $q->where('estado', TramiteEstado::Finalizado)->orWhere('circuito', CircuitoBaja::DigitalIpv))->select('id'))
            ->orderBy('tramite_id')->orderBy('id')->paginate($porPagina);
    }

    /**
     * @param  array<int, Oblea>  $obleas
     * @return list<array<string, mixed>>
     */
    public function filas(array $obleas): array
    {
        $tramites = Tramite::query()->whereKey(array_filter(array_map(static fn (Oblea $o): ?int => $o->tramite_id, $obleas)))->get()->keyBy('id');
        $vehiculos = $this->vehiculos->de(array_values($tramites->map(static fn (Tramite $t): int => $t->caso_id)->all()));
        $piezas = TramitePieza::query()->with('piezaCatalogo')
            ->whereIn('pieza_id', array_filter(array_map(static fn (Oblea $o): ?int => $o->pieza_id, $obleas)))->get()->keyBy('pieza_id');

        return array_values(array_map(static function (Oblea $o) use ($tramites, $vehiculos, $piezas): array {
            $tramite = $tramites->get($o->tramite_id);
            $vehiculo = $vehiculos[$tramite->caso_id ?? 0] ?? null;

            return [
                'uuid' => $o->uuid,
                'numero' => $o->numero,
                'tipo' => $o->tipo->value,
                'estado' => $o->estado->value,
                'perdida_at' => $o->perdida_at?->toIso8601String(),
                'motivo' => $o->baja_motivo,
                'pieza' => $piezas->get($o->pieza_id)?->piezaCatalogo->descripcion,
                'tramite_uuid' => $tramite?->uuid,
                'rp' => $vehiculo?->rp,
                'dominio' => $vehiculo?->dominio,
            ];
        }, $obleas));
    }
}
