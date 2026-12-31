<?php

declare(strict_types=1);

namespace App\Modules\Stock\Application\Queries;

use App\Models\User;
use App\Modules\Casos\Contracts\DatosDeVehiculos;
use App\Modules\Casos\Contracts\FotoDelVehiculo;
use App\Modules\Casos\Contracts\FotosDelCaso;
use App\Modules\Stock\Application\Services\FilasDelMostrador;
use App\Modules\Stock\Domain\Enums\HabilitacionPieza;
use App\Modules\Stock\Domain\Models\FotoPieza;
use App\Modules\Stock\Domain\Models\Pieza;
use App\Modules\Stock\Domain\Models\PiezaHistorial;
use App\Modules\Tramites\Contracts\ObleasDePiezas;
use Illuminate\Database\Eloquent\Collection;

/**
 * La ficha de la pieza (§6.4, C.4): de qué vehículo salió, su oblea, dónde está exactamente y todo lo que le pasó.
 * Lee de la fuente, no del mostrador: una pieza descartada o entregada también tiene su ficha.
 */
final readonly class FichaDePiezaQuery
{
    public function __construct(
        private FilasDelMostrador $filas,
        private DatosDeVehiculos $vehiculos,
        private ObleasDePiezas $obleas,
        private FotosDelCaso $fotos,
    ) {}

    /** @return array<string, mixed> */
    public function de(Pieza $pieza): array
    {
        $fila = $this->filas->todas(new Collection([$pieza]))[$pieza->id];
        $vehiculo = $pieza->caso_id === null ? null : ($this->vehiculos->de([$pieza->caso_id])[$pieza->caso_id] ?? null);

        $oblea = $this->obleas->deLaPieza($pieza->id);

        return [
            'uuid' => $pieza->uuid,
            'nombre' => $fila['nombre_pieza'],
            'rp' => $pieza->rp,
            'oblea' => $fila['oblea_numero'],
            'codigo_historico' => $pieza->codigo_interno_legado,
            'vehiculo' => $vehiculo === null ? null : [
                'uuid' => $vehiculo->casoUuid,
                'dominio' => $vehiculo->dominio,
                'marca' => $vehiculo->marca,
                'modelo' => $vehiculo->modelo,
                'version' => $vehiculo->version,
                'anio' => $vehiculo->anio,
                'combustible' => $vehiculo->combustible,
            ],
            'grupo' => $fila['grupo'],
            'donde' => $fila['donde'],
            'ubicacion' => $pieza->situacion->visibleEnMostrador() ? $fila['etiqueta_ubicacion'] : null,
            'situacion' => $pieza->situacion->value,
            'confirmacion' => $pieza->confirmacion->value,
            'con_documentacion' => $pieza->con_documentacion,
            'tiene_documento_propio' => $pieza->documento_caso_id !== null,
            'habilitacion' => $pieza->habilitacion->value,
            'paso_del_tramite' => $fila['paso_tramite'],
            // Los tres momentos de una pieza con documentación (§6.3).
            'momentos' => ! $pieza->con_documentacion ? null : [
                'en_el_certificado' => in_array($pieza->habilitacion, [HabilitacionPieza::Autorizada, HabilitacionPieza::Habilitada], true),
                'oblea_pegada' => $oblea !== null && $oblea->pegada,
                'habilitada' => $pieza->habilitacion === HabilitacionPieza::Habilitada,
            ],
            'oblea_se_puede_pegar' => $oblea !== null && $oblea->sePuedePegar,
            'solo_venta_directa' => $pieza->solo_venta_directa,
            'estado_conservacion' => $pieza->estado_conservacion?->value,
            'observacion' => $pieza->observacion,
            'fotos' => array_values($pieza->fotos->map(static fn (FotoPieza $foto): array => [
                'uuid' => $foto->uuid,
                'url' => route('archivos.show', $foto->archivo->uuid, absolute: false),
                'url_miniatura' => route('archivos.thumb', $foto->archivo->uuid, absolute: false),
            ])->all()),
            // Si no tiene fotos propias, se ven las del vehículo (C.4).
            'fotos_del_vehiculo' => array_map(
                fn (FotoDelVehiculo $foto): array => $foto->paraMostrar(),
                $pieza->caso_id === null ? [] : ($this->fotos->de([$pieza->caso_id])[$pieza->caso_id] ?? []),
            ),
            'historia' => $this->historia($pieza),
        ];
    }

    /** @return list<array<string, mixed>> de lo último a lo primero */
    private function historia(Pieza $pieza): array
    {
        $renglones = $pieza->historial()->orderByDesc('id')->get();
        $personas = User::query()->whereKey($renglones->pluck('created_by')->filter()->unique()->all())->pluck('name', 'id');

        return array_values($renglones->map(fn (PiezaHistorial $renglon): array => [
            'que' => $renglon->maquina->value,
            'desde' => $renglon->desde,
            'hacia' => $renglon->hacia,
            'motivo' => $renglon->motivo,
            'cuando' => $renglon->created_at->toIso8601String(),
            'quien' => $personas[$renglon->created_by] ?? null,
        ])->all());
    }
}
