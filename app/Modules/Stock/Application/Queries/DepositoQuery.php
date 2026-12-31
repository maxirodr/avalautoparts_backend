<?php

declare(strict_types=1);

namespace App\Modules\Stock\Application\Queries;

use App\Modules\Casos\Contracts\DatosDeVehiculos;
use App\Modules\Predio\Contracts\Ubicaciones;
use App\Modules\Stock\Domain\Enums\ConfirmacionPieza;
use App\Modules\Stock\Domain\Enums\EstadoComercialPieza;
use App\Modules\Stock\Domain\Enums\SituacionPieza;
use App\Modules\Stock\Domain\Models\FotoPieza;
use App\Modules\Stock\Domain\Models\Pieza;
use App\Modules\Tramites\Contracts\CatalogoPiezas;
use App\Modules\Tramites\Contracts\ObleasDePiezas;
use App\Modules\Tramites\Contracts\TramiteDeCaso;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;

/**
 * Lo que mira el depósito en el celular (§6.4, C.4 *Depósito*): las piezas sueltas que bajaron del predio, el lote de
 * un vehículo y lo recibido que todavía espera su estantería. Cada una con su oblea, si el trámite ya deja pegarla.
 */
final readonly class DepositoQuery
{
    public function __construct(
        private CatalogoPiezas $catalogo,
        private DatosDeVehiculos $vehiculos,
        private ObleasDePiezas $obleas,
        private TramiteDeCaso $tramites,
        private Ubicaciones $ubicaciones,
    ) {}

    /**
     * Las sueltas de distintos vehículos: desarmadas con su orden y todavía sin recibir.
     *
     * @return LengthAwarePaginator<int, array<string, mixed>>
     */
    public function sueltas(int $porPagina): LengthAwarePaginator
    {
        $pagina = $this->enStock()->where('situacion', SituacionPieza::Desarmada)->whereNull('recibida_at')
            ->orderBy('updated_at')->orderBy('id')->paginate($porPagina);

        return $pagina->setCollection(collect($this->filas($pagina->getCollection())));
    }

    /**
     * El lote de un vehículo: lo que sigue puesto o desarmado sin recibir, y lo recibido que espera estantería.
     *
     * @return list<array<string, mixed>>
     */
    public function lote(int $casoId): array
    {
        return $this->filas($this->enStock()->where('caso_id', $casoId)
            ->where(fn (Builder $q): Builder => $q
                ->whereIn('situacion', [SituacionPieza::Puesta, SituacionPieza::Desarmada])
                ->orWhere(fn (Builder $q): Builder => $q->where('situacion', SituacionPieza::EnEstanteria)->whereNotNull('recibida_at')))
            ->orderBy('pieza_catalogo_id')->orderBy('id')->get());
    }

    /**
     * Lo recibido en ese depósito que todavía no tiene estantería.
     *
     * @return LengthAwarePaginator<int, array<string, mixed>>
     */
    public function porUbicar(int $depositoId, int $porPagina): LengthAwarePaginator
    {
        $pagina = $this->enStock()->where(['situacion' => SituacionPieza::Desarmada, 'ubicacion_id' => $depositoId])
            ->whereNotNull('recibida_at')->orderBy('recibida_at')->orderBy('id')->paginate($porPagina);

        return $pagina->setCollection(collect($this->filas($pagina->getCollection())));
    }

    /** @return Builder<Pieza> */
    private function enStock(): Builder
    {
        return Pieza::query()->with('estanteria')
            ->where('confirmacion', '!=', ConfirmacionPieza::Descartada)
            ->where('estado_comercial', '!=', EstadoComercialPieza::Vendida);
    }

    /**
     * @param  Collection<int, Pieza>  $piezas
     * @return list<array<string, mixed>>
     */
    private function filas(Collection $piezas): array
    {
        $casoIds = array_values(array_unique(array_filter($piezas->pluck('caso_id')->all(), is_int(...))));
        $catalogo = $this->catalogo->porIds(array_values(array_unique($piezas->pluck('pieza_catalogo_id')->all())));
        $vehiculos = $this->vehiculos->de($casoIds);
        $pasos = $this->tramites->pasos($casoIds);
        $fotos = FotoPieza::query()->whereIn('pieza_id', $piezas->modelKeys())->selectRaw('pieza_id, COUNT(*) as n')
            ->groupBy('pieza_id')->pluck('n', 'pieza_id');

        return array_values($piezas->map(function (Pieza $pieza) use ($catalogo, $vehiculos, $pasos, $fotos): array {
            $vehiculo = $pieza->caso_id === null ? null : ($vehiculos[$pieza->caso_id] ?? null);
            $oblea = $this->obleas->deLaPieza($pieza->id);

            return [
                'uuid' => $pieza->uuid,
                'nombre' => isset($catalogo[$pieza->pieza_catalogo_id]) ? $catalogo[$pieza->pieza_catalogo_id]->descripcion : 'Pieza',
                'rp' => $pieza->rp,
                'caso_uuid' => $vehiculo?->casoUuid,
                'vehiculo' => $vehiculo === null ? null : trim(implode(' ', array_filter([$vehiculo->marca, $vehiculo->modelo, $vehiculo->anio === null ? null : (string) $vehiculo->anio]))),
                'con_documentacion' => $pieza->con_documentacion,
                'identificacion' => $oblea->numero ?? $pieza->identificacionSinOblea(),
                'habilitacion' => $pieza->habilitacion->value,
                'paso_tramite' => $pieza->caso_id === null ? null : ($pasos[$pieza->caso_id] ?? null),
                'oblea' => $oblea === null ? null : [
                    'numero' => $oblea->numero,
                    'pegada' => $oblea->pegada,
                    'perdida' => $oblea->perdida,
                    'se_puede_pegar' => $oblea->sePuedePegar,
                ],
                'situacion' => $pieza->situacion->value,
                'recibida' => $pieza->recibida_at !== null,
                'donde' => $pieza->estanteria !== null ? $pieza->estanteria->nombre : ($pieza->ubicacion_id === null ? null : $this->ubicaciones->porId($pieza->ubicacion_id)?->nombre),
                'estado_conservacion' => $pieza->estado_conservacion?->value,
                'observacion' => $pieza->observacion,
                'solo_venta_directa' => $pieza->solo_venta_directa,
                'fotos' => (int) ($fotos[$pieza->id] ?? 0),
            ];
        })->all());
    }
}
