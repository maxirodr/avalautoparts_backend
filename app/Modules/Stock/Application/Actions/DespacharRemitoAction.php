<?php

declare(strict_types=1);

namespace App\Modules\Stock\Application\Actions;

use App\Modules\Predio\Contracts\UbicacionDeVehiculos;
use App\Modules\Stock\Application\Services\HistorialDePieza;
use App\Modules\Stock\Application\Services\LugarDePieza;
use App\Modules\Stock\Domain\Enums\EstadoComercialPieza;
use App\Modules\Stock\Domain\Enums\EstadoRemito;
use App\Modules\Stock\Domain\Enums\MaquinaPieza;
use App\Modules\Stock\Domain\Enums\SituacionPieza;
use App\Modules\Stock\Domain\Models\Pieza;
use App\Modules\Stock\Domain\Models\RemitoInterno;
use App\Modules\Stock\Events\PiezaMovida;
use App\Modules\Stock\Events\RemitoInternoGenerado;
use App\Modules\Tramites\Contracts\CatalogoPiezas;
use App\Modules\Tramites\Contracts\ObleasDePiezas;
use App\Shared\Exceptions\ReglaDeNegocioException;
use App\Shared\Secuencias\Secuencias;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * Despachar genera el remito solo (§6.4): toma su número, deja escrito con qué sale cada pieza (RP, oblea si la tiene,
 * estado y el estante o lugar de donde sale) y las pone viajando. El control de la camioneta se hace contra esta lista.
 */
final readonly class DespacharRemitoAction
{
    public const string SECUENCIA = 'remito_interno';

    public function __construct(
        private Secuencias $secuencias,
        private LugarDePieza $lugares,
        private ObleasDePiezas $obleas,
        private CatalogoPiezas $catalogo,
        private HistorialDePieza $historial,
        private UbicacionDeVehiculos $vehiculos,
    ) {}

    public function execute(RemitoInterno $remito, int $actorId): RemitoInterno
    {
        return DB::transaction(function () use ($remito, $actorId): RemitoInterno {
            $remito = RemitoInterno::query()->whereKey($remito->id)->lockForUpdate()->sole();
            if ($remito->estado !== EstadoRemito::Armado) {
                return $remito;
            }

            $lineas = $remito->lineas()->get();
            if ($lineas->isEmpty()) {
                throw new ReglaDeNegocioException('remito_vacio', 'El remito no tiene piezas.');
            }
            $piezas = Pieza::query()->with('estanteria')->whereKey($lineas->pluck('pieza_id')->all())->orderBy('id')->lockForUpdate()->get()->keyBy('id');
            $numeros = $this->obleas->numeros(array_values(array_map(static fn (Pieza $pieza): int => $pieza->id, $piezas->all())));
            $catalogo = $this->catalogo->porIds(array_values(array_unique($piezas->pluck('pieza_catalogo_id')->all())));

            $numero = $this->secuencias->siguiente(self::SECUENCIA);
            $remito->forceFill(['numero' => $numero, 'estado' => EstadoRemito::Despachado, 'despachado_at' => CarbonImmutable::now(),
                'despachado_por' => $actorId, 'updated_by' => $actorId])->save();

            foreach ($lineas as $linea) {
                $pieza = $piezas->get($linea->pieza_id);
                if ($pieza === null || $pieza->estado_comercial === EstadoComercialPieza::Vendida || ! $this->lugares->estaEn($pieza, $remito->origen_ubicacion_id)) {
                    throw new ReglaDeNegocioException('pieza_no_esta_en_el_origen', 'Una de las piezas ya no está en el origen. Sacala del remito y volvé a despacharlo.');
                }
                $linea->forceFill([
                    'descripcion' => isset($catalogo[$pieza->pieza_catalogo_id]) ? mb_substr($catalogo[$pieza->pieza_catalogo_id]->descripcion, 0, 160) : null,
                    'oblea_numero' => $numeros[$pieza->id] ?? null,
                    'estado_conservacion' => $pieza->estado_conservacion?->value,
                    'origen_texto' => mb_substr($this->saleDe($pieza), 0, 120),
                ])->save();
                $this->salir($pieza, $remito, $actorId);
            }

            event(new RemitoInternoGenerado($remito->id, $remito->uuid, $numero));

            return $remito;
        });
    }

    /** El estante de donde sale; la que todavía no pasó por un depósito, la zona del predio donde está su vehículo. */
    private function saleDe(Pieza $pieza): string
    {
        if ($pieza->estanteria_id === null && $pieza->recibida_at === null && $pieza->caso_id !== null) {
            return $this->vehiculos->actual($pieza->caso_id)->etiqueta ?? $this->lugares->texto($pieza);
        }

        return $this->lugares->texto($pieza);
    }

    private function salir(Pieza $pieza, RemitoInterno $remito, int $actorId): void
    {
        $desde = $pieza->situacion;
        $estanteria = $pieza->estanteria_id;
        $pieza->forceFill(['situacion' => SituacionPieza::EnTransito, 'estanteria_id' => null, 'updated_by' => $actorId])->save();
        $this->historial->anotar($pieza, MaquinaPieza::Situacion, $desde->value, SituacionPieza::EnTransito->value, $actorId,
            "Salió en el remito {$remito->etiqueta()} hacia {$this->lugares->nombre($remito->destino_ubicacion_id)}",
            'remito_interno', $remito->uuid, estanteriaDesdeId: $estanteria);
        event(new PiezaMovida($pieza->id, $pieza->caso_id));
    }
}
