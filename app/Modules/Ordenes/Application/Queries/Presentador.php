<?php

declare(strict_types=1);

namespace App\Modules\Ordenes\Application\Queries;

use App\Modules\Casos\Contracts\CasoLookup;
use App\Modules\Identidad\Contracts\Autorizaciones;
use App\Modules\Identidad\Contracts\AutorizacionPendiente;
use App\Modules\Ordenes\Application\Actions\PedirDesarmeAction;
use App\Modules\Ordenes\Application\Services\Demoras;
use App\Modules\Ordenes\Application\Services\LugarDeLasPartes;
use App\Modules\Ordenes\Domain\Enums\EstadoOrden;
use App\Modules\Ordenes\Domain\Enums\PrioridadOrden;
use App\Modules\Ordenes\Domain\Models\ConsultaBuscador;
use App\Modules\Ordenes\Domain\Models\OrdenDesarme;
use App\Modules\Ordenes\Domain\Models\RechazoOrden;
use App\Modules\Stock\Contracts\PiezasParaDesarmar;
use App\Modules\Tramites\Contracts\CatalogoPiezas;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;

/**
 * Arma lo que ve la pantalla de una orden, con todo lo que el que desarma necesita sin preguntar (C.5): el vehículo y
 * dónde está (zona y sector), la pieza con su condición de entrega, el vendedor y para qué cliente.
 * Carga en lote: una consulta por fuente, no una por fila.
 */
final readonly class Presentador
{
    public function __construct(
        private CasoLookup $casos,
        private CatalogoPiezas $catalogo,
        private PiezasParaDesarmar $piezas,
        private LugarDeLasPartes $dondeEstan,
        private DatosDePresentacion $datos,
        private Demoras $demoras,
        private MovimientoDeLaOrden $movimientos,
        private Autorizaciones $autorizaciones,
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
        $casoIds = DatosDePresentacion::ids($ordenes->pluck('caso_id'));
        $casos = $this->casos->porIds($casoIds);
        $catalogo = $this->catalogo->porIds(DatosDePresentacion::ids($ordenes->pluck('pieza_catalogo_id')));
        $piezas = $this->piezas->porIds(DatosDePresentacion::ids($ordenes->pluck('pieza_id')));
        $donde = $this->dondeEstan->enLote(array_values($ordenes->map(fn (OrdenDesarme $o): array => [$o->caso_id, $o->estructura_id])->all()));
        $personas = $this->datos->personas($ordenes->flatMap(fn (OrdenDesarme $o): array => [$o->vendedor_id, $o->asignada_a, $o->dirigida_a]));
        $fotos = $this->datos->fotos($ordenes->map(fn (OrdenDesarme $o): ?int => $o->rechazo?->archivo_id));
        $limite = $this->demoras->limite();
        $movimientos = $this->movimientos->de($ordenes);
        $autorizaciones = $this->autorizaciones->pendientesSobre(PedirDesarmeAction::SUJETO, DatosDePresentacion::ids($ordenes->pluck('id')));
        $consultas = ConsultaBuscador::query()->whereIn('id', $ordenes->pluck('consulta_id')->filter()->all())->pluck('uuid', 'id');

        return array_values($ordenes->map(fn (OrdenDesarme $orden): array => [
            // «Hace cuánto está cada una» (C.5): el front cuenta desde `pedida_at`; acá va si ya esperó demasiado.
            'demorada' => $this->demoras->demorada($orden, $limite),
            'uuid' => $orden->uuid,
            'estado' => $orden->estado->value,
            'estado_etiqueta' => $this->datos->etiqueta($orden->estado),
            'abierta' => $orden->estado->abierta(),
            'area' => $orden->area->value,
            'area_etiqueta' => $orden->area->etiqueta(),
            'cliente_esperando' => $orden->prioridad === PrioridadOrden::ClienteEsperando,
            'pieza' => [
                'uuid' => $piezas[$orden->pieza_id]->uuid ?? null,
                ...$this->datos->pieza($catalogo[$orden->pieza_catalogo_id] ?? null),
            ],
            // Del vehículo partido, dónde está la parte que tiene la pieza y cuál es (chasis o cabina); si no, null.
            'vehiculo' => $this->datos->vehiculo($casos[$orden->caso_id] ?? null, ($donde[LugarDeLasPartes::clave($orden->caso_id, $orden->estructura_id)] ?? null)?->etiqueta),
            'parte' => $orden->estructura_id === null ? null : ($donde[LugarDeLasPartes::clave($orden->caso_id, $orden->estructura_id)] ?? null)?->parte,
            'ubicacion' => $this->datos->ubicacionNombre($orden->ubicacion_id),
            'sucursal_retiro' => $this->datos->ubicacionNombre($orden->sucursal_retiro_id),
            'vendedor' => $personas[$orden->vendedor_id] ?? null,
            'cliente_nombre' => $orden->cliente_nombre,
            'dirigida_a' => $orden->dirigida_a === null ? null : ($personas[$orden->dirigida_a] ?? null),
            'asignada_a' => $orden->asignada_a === null ? null : ($personas[$orden->asignada_a] ?? null),
            'nota' => $orden->nota,
            // Se pidió con el aviso de stock existente a la vista (§6.5): la decisión queda para las estadísticas.
            'aviso_stock_omitido' => $orden->aviso_stock_omitido,
            'consulta_uuid' => $orden->consulta_id === null ? null : $consultas[$orden->consulta_id] ?? null,
            'esperando_autorizacion' => $orden->estado === EstadoOrden::EsperandoAutorizacion,
            // Qué autorizaciones de un superior esperan sobre la orden (§6.5), con el uuid de cada pedido para abrirlo.
            'autorizaciones_pendientes' => array_map(fn (AutorizacionPendiente $a): array => $a->aArray(), $autorizaciones[$orden->id] ?? []),
            // Por qué no avanza la que espera el auto (§6.5): el pedido a las grúas, con su estado y su responsable.
            'movimiento' => $movimientos[$orden->id] ?? null,
            'pedida_at' => $orden->pedida_at->toIso8601String(),
            'en_desarme_at' => $orden->en_desarme_at?->toIso8601String(),
            'lista_at' => $orden->lista_at?->toIso8601String(),
            'llego_a_sucursal_at' => $orden->llego_a_sucursal_at?->toIso8601String(),
            'rechazada_at' => $orden->rechazada_at?->toIso8601String(),
            'rechazo' => $orden->rechazo === null ? null : $this->rechazo($orden->rechazo, $fotos),
        ])->values()->all());
    }

    /**
     * @param  array<int, array{uuid: string, url: string, url_miniatura: string}>  $fotos
     * @return array<string, mixed>
     */
    private function rechazo(RechazoOrden $rechazo, array $fotos): array
    {
        return [
            'motivo' => $rechazo->motivo->value,
            'motivo_etiqueta' => $this->datos->etiqueta($rechazo->motivo),
            'comentario' => $rechazo->comentario,
            'foto' => $rechazo->archivo_id === null ? null : $fotos[$rechazo->archivo_id] ?? null,
            'corrige_stock' => $rechazo->corrige_stock,
            // El ajuste espera a un superior, se aplicó o no se aprobó (C.5 «corrige el stock · espera aprobación»).
            'ajuste' => $rechazo->ajuste?->value,
            'ajuste_etiqueta' => $this->datos->etiqueta($rechazo->ajuste),
            'autorizacion_uuid' => $rechazo->autorizacion_uuid,
        ];
    }
}
