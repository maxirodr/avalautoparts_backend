<?php

declare(strict_types=1);

namespace App\Modules\Ordenes\Application\Queries;

use App\Modules\Casos\Contracts\CasoLookup;
use App\Modules\Ordenes\Domain\Models\ConsultaBuscador;
use App\Modules\Ordenes\Domain\Models\MensajeConsulta;
use App\Modules\Ordenes\Domain\Models\OrdenDesarme;
use App\Modules\Predio\Contracts\UbicacionDeVehiculos;
use App\Modules\Stock\Contracts\PiezasParaDesarmar;
use App\Modules\Tramites\Contracts\CatalogoPiezas;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;

/**
 * Arma lo que ve la pantalla de una consulta al buscador (C.5): el vehículo y dónde está, la pieza (y si todavía es
 * sugerida, para confirmarla al verla), el hilo con sus fotos y cuánto tardó la respuesta. Carga en lote.
 */
final readonly class PresentadorDeConsultas
{
    public function __construct(
        private CasoLookup $casos,
        private CatalogoPiezas $catalogo,
        private PiezasParaDesarmar $piezas,
        private UbicacionDeVehiculos $dondeEstan,
        private DatosDePresentacion $datos,
    ) {}

    /**
     * @param  EloquentCollection<int, ConsultaBuscador>  $consultas
     * @return list<array<string, mixed>>
     */
    public function consultas(EloquentCollection $consultas, bool $conMensajes = false): array
    {
        if ($consultas->isEmpty()) {
            return [];
        }
        if ($conMensajes) {
            $consultas->loadMissing('mensajes');
        }
        $casoIds = DatosDePresentacion::ids($consultas->pluck('caso_id'));
        $casos = $this->casos->porIds($casoIds);
        $catalogo = $this->catalogo->porIds(DatosDePresentacion::ids($consultas->pluck('pieza_catalogo_id')));
        $piezas = $this->piezas->porIds(DatosDePresentacion::ids($consultas->pluck('pieza_id')));
        $donde = $this->dondeEstan->actuales($casoIds);
        $mensajes = $conMensajes ? $consultas->flatMap(fn (ConsultaBuscador $c) => $c->mensajes) : collect();
        $personas = $this->datos->personas($consultas->flatMap(fn (ConsultaBuscador $c): array => [$c->vendedor_id, $c->buscador_id])->merge($mensajes->pluck('autor_id')));
        $fotos = $this->datos->fotos($mensajes->pluck('archivo_id'));
        $ordenes = OrdenDesarme::query()->whereIn('id', $consultas->pluck('orden_id')->filter()->all())->pluck('uuid', 'id');
        $primeros = MensajeConsulta::query()->whereIn('consulta_id', $consultas->pluck('id')->all())->where('de_buscador', false)
            ->orderBy('id')->get(['consulta_id', 'texto'])->unique('consulta_id')->pluck('texto', 'consulta_id');

        return array_values($consultas->map(function (ConsultaBuscador $consulta) use ($casos, $catalogo, $piezas, $donde, $personas, $fotos, $ordenes, $primeros, $conMensajes): array {
            $pieza = $consulta->pieza_id === null ? null : ($piezas[$consulta->pieza_id] ?? null);

            return [
                'uuid' => $consulta->uuid,
                'estado' => $consulta->estado->value,
                'estado_etiqueta' => $this->datos->etiqueta($consulta->estado),
                'pregunta' => $primeros[$consulta->id] ?? null,
                'pieza' => [
                    'uuid' => $pieza?->uuid,
                    // Null: la pieza no estaba cargada en el stock. True: figura sugerida y el buscador la confirma al verla (§10).
                    'a_confirmar' => $pieza?->estaAConfirmar(),
                    ...$this->datos->pieza($catalogo[$consulta->pieza_catalogo_id] ?? null),
                ],
                'vehiculo' => $this->datos->vehiculo($casos[$consulta->caso_id] ?? null, $donde[$consulta->caso_id]->etiqueta ?? null),
                'ubicacion' => $this->datos->ubicacionNombre($consulta->ubicacion_id),
                'vendedor' => $personas[$consulta->vendedor_id] ?? null,
                'buscador' => $consulta->buscador_id === null ? null : ($personas[$consulta->buscador_id] ?? null),
                'creada_at' => $consulta->created_at->toIso8601String(),
                'respondida_at' => $consulta->respondida_at?->toIso8601String(),
                'minutos_de_respuesta' => $consulta->minutosDeRespuesta(),
                'cerrada_at' => $consulta->cerrada_at?->toIso8601String(),
                'orden_uuid' => $consulta->orden_id === null ? null : $ordenes[$consulta->orden_id] ?? null,
                'mensajes' => ! $conMensajes ? null : $consulta->mensajes->map(fn (MensajeConsulta $m): array => [
                    'uuid' => $m->uuid,
                    'autor' => $personas[$m->autor_id] ?? null,
                    'de_buscador' => $m->de_buscador,
                    'texto' => $m->texto,
                    'foto' => $m->archivo_id === null ? null : $fotos[$m->archivo_id] ?? null,
                    'created_at' => $m->created_at->toIso8601String(),
                ])->values()->all(),
            ];
        })->all());
    }
}
