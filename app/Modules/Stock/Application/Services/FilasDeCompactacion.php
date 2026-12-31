<?php

declare(strict_types=1);

namespace App\Modules\Stock\Application\Services;

use App\Modules\Casos\Contracts\CasoLookup;
use App\Modules\Casos\Contracts\DatosDeVehiculos;
use App\Modules\Predio\Contracts\UbicacionDeVehiculos;
use App\Modules\Stock\Application\Data\UnidadACompactar;
use App\Modules\Stock\Contracts\OrdenesDeLosVehiculos;
use App\Modules\Stock\Domain\Enums\ConfirmacionPieza;
use App\Modules\Stock\Domain\Enums\EstadoComercialPieza;
use App\Modules\Stock\Domain\Enums\EstadoCompactacion;
use App\Modules\Stock\Domain\Enums\EstadoFaltante;
use App\Modules\Stock\Domain\Enums\SituacionPieza;
use App\Modules\Stock\Domain\Enums\ViaCompactacion;
use App\Modules\Stock\Domain\Models\Compactacion;
use App\Modules\Stock\Domain\Models\Faltante;
use App\Modules\Stock\Domain\Models\Pieza;
use App\Modules\Stock\Domain\Rules\CompactacionPermitida;
use App\Modules\Tramites\Contracts\TramiteDeCaso;
use Illuminate\Support\Collection;

/**
 * Cómo se ve cada candidato a compactar (§6.4, C.4): qué vehículo es y dónde está, la cuenta de sus piezas —cuántas se
 * pidieron, cuántas se vendieron, cuántas quedan en el depósito, cuántas siguen puestas y cuántas faltan— y lo que el
 * sistema controla antes de dejar marcarlo. Del vehículo partido, lo puesto y sus controles son los de cada parte.
 */
final readonly class FilasDeCompactacion
{
    public function __construct(
        private DatosDeVehiculos $vehiculos,
        private CasoLookup $casos,
        private TramiteDeCaso $tramites,
        private OrdenesDeLosVehiculos $ordenes,
        private UbicacionDeVehiculos $dondeEstan,
        private LugaresDeEstructuras $lugares,
    ) {}

    /**
     * @param  list<UnidadACompactar>  $unidades
     * @return list<array<string, mixed>>
     */
    public function de(array $unidades): array
    {
        $casoIds = array_values(array_unique(array_map(static fn (UnidadACompactar $u): int => $u->casoId, $unidades)));
        if ($casoIds === []) {
            return [];
        }

        $vehiculos = $this->vehiculos->de($casoIds);
        $tramites = $this->tramites->aptitudes(array_values($this->casos->porIds($casoIds)));
        $pedidas = $this->ordenes->piezasPedidas($casoIds);
        $conOrden = array_flip($this->ordenes->piezasConOrdenAbierta($casoIds));
        $piezas = Pieza::query()->whereIn('caso_id', $casoIds)->where('confirmacion', '!=', ConfirmacionPieza::Descartada)
            ->get(['id', 'caso_id', 'estructura_id', 'situacion', 'estado_comercial']);
        $faltan = array_flip(Faltante::query()->where('estado', '!=', EstadoFaltante::Resuelto)
            ->whereIn('pieza_id', $piezas->pluck('id')->all())->pluck('pieza_id')->all());
        $compactaciones = Compactacion::query()->whereIn('caso_id', $casoIds)->whereIn('estado', EstadoCompactacion::vigentes())->get()
            ->keyBy(static fn (Compactacion $c): string => UnidadACompactar::claveDe($c->caso_id, $c->estructura_id));
        $lugaresEnteros = $this->dondeEstan->actuales($casoIds);
        $lugaresDePartes = $this->lugares->etiquetas($this->lugares->de(array_values(array_filter(
            array_map(static fn (UnidadACompactar $u): ?int => $u->parte?->id, $unidades),
        ))));
        $porCaso = $piezas->groupBy('caso_id');

        return array_map(function (UnidadACompactar $unidad) use ($vehiculos, $tramites, $pedidas, $conOrden, $faltan, $compactaciones, $lugaresEnteros, $lugaresDePartes, $porCaso): array {
            /** @var Collection<int, Pieza> $delVehiculo */
            $delVehiculo = $porCaso->get($unidad->casoId) ?? collect();
            $puestas = $delVehiculo->filter(static fn (Pieza $p): bool => $p->situacion === SituacionPieza::Puesta
                && ($unidad->parte === null || $p->estructura_id === $unidad->parte->id));
            $comprometidas = $puestas->filter(static fn (Pieza $p): bool => $p->estado_comercial !== EstadoComercialPieza::Disponible)->count();
            $ordenesAbiertas = $puestas->filter(static fn (Pieza $p): bool => isset($conOrden[$p->id]))->count();
            $tramiteFinalizado = isset($tramites[$unidad->casoId]) && $tramites[$unidad->casoId]->apto;
            $vehiculo = $vehiculos[$unidad->casoId] ?? null;
            $compactacion = $compactaciones->get($unidad->clave());

            return [
                'caso_uuid' => $vehiculo?->casoUuid,
                'rp' => $vehiculo?->rp,
                'dominio' => $vehiculo?->dominio,
                'vehiculo' => $vehiculo === null ? null : trim(implode(' ', array_filter([$vehiculo->marca, $vehiculo->modelo, $vehiculo->anio === null ? null : (string) $vehiculo->anio]))),
                'parte' => $unidad->parte?->tipo->value,
                'estructura_uuid' => $unidad->parte?->uuid,
                'donde_esta' => $unidad->parte === null
                    ? ($lugaresEnteros[$unidad->casoId] ?? null)?->etiqueta
                    : ($lugaresDePartes[$unidad->parte->id] ?? null),
                'piezas' => [
                    'cargadas' => $delVehiculo->count(),
                    'pedidas' => $pedidas[$unidad->casoId] ?? 0,
                    'vendidas' => $delVehiculo->filter(static fn (Pieza $p): bool => $p->estado_comercial === EstadoComercialPieza::Vendida)->count(),
                    'en_deposito' => $delVehiculo->filter(static fn (Pieza $p): bool => in_array($p->situacion, [SituacionPieza::Desarmada, SituacionPieza::EnEstanteria, SituacionPieza::EnTransito], true))->count(),
                    'en_el_vehiculo' => $puestas->count(),
                    'faltantes' => $delVehiculo->filter(static fn (Pieza $p): bool => isset($faltan[$p->id]))->count(),
                ],
                'controles' => [
                    'dado_de_baja' => true,
                    'tramite_finalizado' => $tramiteFinalizado,
                    'piezas_comprometidas' => $comprometidas,
                    'ordenes_abiertas' => $ordenesAbiertas,
                    'pendientes' => array_values(CompactacionPermitida::pendientes($tramiteFinalizado, $comprometidas, $ordenesAbiertas)),
                    'pide_autorizacion' => CompactacionPermitida::pendientes($tramiteFinalizado, $comprometidas, $ordenesAbiertas) !== [],
                    // Desde la lista; directo desde el patio o desde logística se confirma y se explica siempre (D-308).
                    'pide_confirmacion_y_motivo' => CompactacionPermitida::exigeConfirmacionYMotivo(ViaCompactacion::Lista, $puestas->count()),
                ],
                'compactacion' => $compactacion === null ? null : self::compactacion($compactacion),
            ];
        }, $unidades);
    }

    /** @return array<string, mixed> */
    public static function compactacion(Compactacion $c): array
    {
        return [
            'uuid' => $c->uuid,
            'estado' => $c->estado->value,
            'via' => $c->via->value,
            'motivo' => $c->motivo,
            'autorizacion_uuid' => $c->autorizacion_uuid,
            'motivo_no_autorizada' => $c->motivo_no_autorizada,
            'marcada_at' => $c->marcada_at?->toIso8601String(),
            'retirado_at' => $c->retirado_at?->toIso8601String(),
            // Marcado sigue ocupando su lugar: se libera recién cuando se registra que se lo llevaron (§6.4).
            'ocupa_su_lugar' => $c->estado !== EstadoCompactacion::Retirada,
        ];
    }
}
