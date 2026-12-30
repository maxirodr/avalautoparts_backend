<?php

declare(strict_types=1);

namespace App\Modules\Ordenes\Application\Queries;

use App\Models\User;
use App\Modules\Casos\Contracts\CasoLookup;
use App\Modules\Casos\Contracts\CasoResumen;
use App\Modules\Ordenes\Contracts\PiezasParaDesarmar;
use App\Modules\Ordenes\Domain\Enums\EstadoOrden;
use App\Modules\Ordenes\Domain\Enums\PrioridadOrden;
use App\Modules\Ordenes\Domain\Models\ConsultaBuscador;
use App\Modules\Ordenes\Domain\Models\MensajeConsulta;
use App\Modules\Ordenes\Domain\Models\OrdenDesarme;
use App\Modules\Predio\Contracts\UbicacionDeVehiculos;
use App\Modules\Predio\Contracts\Ubicaciones;
use App\Modules\Tramites\Contracts\CatalogoPiezas;
use App\Modules\Tramites\Contracts\PiezaCatalogoData;
use App\Shared\Archivos\Archivo;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Support\Collection;

/**
 * Arma lo que ve la pantalla de una orden o una consulta, con todo lo que el que desarma necesita sin preguntar
 * (C.5): el vehículo y dónde está (sector), la pieza con su condición de entrega, el vendedor y para qué cliente.
 * Carga en lote: una consulta por fuente, no una por fila.
 */
final class Presentador
{
    /** @var array<int, string|null> */
    private array $nombres = [];

    public function __construct(
        private readonly CasoLookup $casos,
        private readonly CatalogoPiezas $catalogo,
        private readonly PiezasParaDesarmar $piezas,
        private readonly UbicacionDeVehiculos $dondeEstan,
        private readonly Ubicaciones $ubicaciones,
    ) {}

    /**
     * @param  EloquentCollection<int, OrdenDesarme>  $ordenes
     * @return list<array<string, mixed>>
     */
    public function ordenes(EloquentCollection $ordenes): array
    {
        if ($ordenes->isEmpty()) {
            return [];
        }
        $ordenes->loadMissing('rechazo');
        $casos = $this->casos->porIds(self::ids($ordenes->pluck('caso_id')));
        $catalogo = $this->catalogo->porIds(self::ids($ordenes->pluck('pieza_catalogo_id')));
        $piezas = $this->piezas->porIds(self::ids($ordenes->pluck('pieza_id')));
        $donde = $this->dondeEstan->actuales(self::ids($ordenes->pluck('caso_id')));
        $personas = $this->personas($ordenes->flatMap(fn (OrdenDesarme $o): array => [$o->vendedor_id, $o->asignada_a, $o->dirigida_a]));
        $archivos = $this->archivos($ordenes->map(fn (OrdenDesarme $o): ?int => $o->rechazo?->archivo_id));
        $consultas = ConsultaBuscador::query()->whereIn('id', $ordenes->pluck('consulta_id')->filter()->all())->pluck('uuid', 'id');

        return array_values($ordenes->map(fn (OrdenDesarme $orden): array => [
            'uuid' => $orden->uuid,
            'estado' => $orden->estado->value,
            'abierta' => $orden->estado->abierta(),
            'area' => $orden->area->value,
            'area_etiqueta' => $orden->area->etiqueta(),
            'cliente_esperando' => $orden->prioridad === PrioridadOrden::ClienteEsperando,
            'pieza' => [
                'uuid' => $piezas[$orden->pieza_id]->uuid ?? null,
                ...$this->pieza($catalogo[$orden->pieza_catalogo_id] ?? null),
            ],
            'vehiculo' => $this->vehiculo($casos[$orden->caso_id] ?? null, $donde[$orden->caso_id]->etiqueta ?? null),
            'ubicacion' => $this->ubicacionNombre($orden->ubicacion_id),
            'sucursal_retiro' => $orden->sucursal_retiro_id === null ? null : $this->ubicacionNombre($orden->sucursal_retiro_id),
            'vendedor' => $personas[$orden->vendedor_id] ?? null,
            'cliente_nombre' => $orden->cliente_nombre,
            'dirigida_a' => $orden->dirigida_a === null ? null : ($personas[$orden->dirigida_a] ?? null),
            'asignada_a' => $orden->asignada_a === null ? null : ($personas[$orden->asignada_a] ?? null),
            'nota' => $orden->nota,
            'consulta_uuid' => $orden->consulta_id === null ? null : $consultas[$orden->consulta_id] ?? null,
            'esperando_autorizacion' => $orden->estado === EstadoOrden::EsperandoAutorizacion,
            'pedida_at' => $orden->pedida_at->toIso8601String(),
            'en_desarme_at' => $orden->en_desarme_at?->toIso8601String(),
            'lista_at' => $orden->lista_at?->toIso8601String(),
            'rechazada_at' => $orden->rechazada_at?->toIso8601String(),
            'rechazo' => $orden->rechazo === null ? null : [
                'motivo' => $orden->rechazo->motivo->value,
                'motivo_etiqueta' => $orden->rechazo->motivo->etiqueta(),
                'comentario' => $orden->rechazo->comentario,
                'foto_uuid' => $orden->rechazo->archivo_id === null ? null : $archivos[$orden->rechazo->archivo_id] ?? null,
                'corrige_stock' => $orden->rechazo->corrige_stock,
            ],
        ])->values()->all());
    }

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
        $casos = $this->casos->porIds(self::ids($consultas->pluck('caso_id')));
        $catalogo = $this->catalogo->porIds(self::ids($consultas->pluck('pieza_catalogo_id')));
        $piezas = $this->piezas->porIds(self::ids($consultas->pluck('pieza_id')));
        $donde = $this->dondeEstan->actuales(self::ids($consultas->pluck('caso_id')));
        $mensajes = $conMensajes ? $consultas->flatMap(fn (ConsultaBuscador $c) => $c->mensajes) : collect();
        $personas = $this->personas($consultas->flatMap(fn (ConsultaBuscador $c): array => [$c->vendedor_id, $c->buscador_id])->merge($mensajes->pluck('autor_id')));
        $archivos = $this->archivos($mensajes->pluck('archivo_id'));
        $ordenes = OrdenDesarme::query()->whereIn('id', $consultas->pluck('orden_id')->filter()->all())->pluck('uuid', 'id');
        $primeros = MensajeConsulta::query()->whereIn('consulta_id', $consultas->pluck('id')->all())->where('de_buscador', false)
            ->orderBy('id')->get(['consulta_id', 'texto'])->unique('consulta_id')->pluck('texto', 'consulta_id');

        return array_values($consultas->map(fn (ConsultaBuscador $consulta): array => [
            'uuid' => $consulta->uuid,
            'estado' => $consulta->estado->value,
            'pregunta' => $primeros[$consulta->id] ?? null,
            'pieza' => [
                'uuid' => $consulta->pieza_id === null ? null : ($piezas[$consulta->pieza_id]->uuid ?? null),
                ...$this->pieza($catalogo[$consulta->pieza_catalogo_id] ?? null),
            ],
            'vehiculo' => $this->vehiculo($casos[$consulta->caso_id] ?? null, $donde[$consulta->caso_id]->etiqueta ?? null),
            'ubicacion' => $this->ubicacionNombre($consulta->ubicacion_id),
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
                'foto_uuid' => $m->archivo_id === null ? null : $archivos[$m->archivo_id] ?? null,
                'created_at' => $m->created_at->toIso8601String(),
            ])->values()->all(),
        ])->all());
    }

    /** @return array<string, mixed> */
    private function pieza(?PiezaCatalogoData $pieza): array
    {
        return [
            'catalogo_uuid' => $pieza?->uuid,
            'codigo' => $pieza?->codigoOficial,
            'descripcion' => $pieza?->descripcion,
            // Cómo se entrega (D-016): «SIN LA TRABA», motor semiarmado… El que desarma la saca así.
            'condicion_entrega' => $pieza?->condicionEntrega,
        ];
    }

    /** @return array<string, mixed>|null */
    private function vehiculo(?CasoResumen $caso, ?string $dondeEsta): ?array
    {
        return $caso === null ? null : [
            'caso_uuid' => $caso->uuid,
            'rp' => $caso->rp,
            'marca' => $caso->marca,
            'modelo' => $caso->modelo,
            'anio' => $caso->anio,
            'donde_esta' => $dondeEsta,
        ];
    }

    private function ubicacionNombre(int $id): ?string
    {
        return $this->nombres[$id] ??= $this->ubicaciones->porId($id)?->nombre;
    }

    /**
     * @param  Collection<int, int|null>  $ids
     * @return array<int, array{uuid: string, nombre: string}>
     */
    private function personas(Collection $ids): array
    {
        return User::query()->whereIn('id', $ids->filter()->unique()->values()->all())->get(['id', 'uuid', 'name'])
            ->mapWithKeys(fn (User $u): array => [(int) $u->getKey() => ['uuid' => $u->uuid, 'nombre' => $u->name]])->all();
    }

    /**
     * @param  Collection<int, int|null>  $ids
     * @return array<int, string>
     */
    private function archivos(Collection $ids): array
    {
        $ids = $ids->filter()->unique()->values()->all();

        return $ids === [] ? [] : Archivo::query()->whereIn('id', $ids)->pluck('uuid', 'id')->all();
    }

    /**
     * @param  Collection<array-key, mixed>  $valores
     * @return list<int>
     */
    private static function ids(Collection $valores): array
    {
        return array_values(array_unique(array_map(intval(...), array_filter($valores->all(), is_numeric(...)))));
    }
}
