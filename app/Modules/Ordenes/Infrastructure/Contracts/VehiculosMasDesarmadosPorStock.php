<?php

declare(strict_types=1);

namespace App\Modules\Ordenes\Infrastructure\Contracts;

use App\Modules\Casos\Contracts\CasoLookup;
use App\Modules\Ordenes\Contracts\VehiculoMasDesarmado;
use App\Modules\Ordenes\Contracts\VehiculosMasDesarmados;
use App\Modules\Ordenes\Domain\Enums\EstadoOrden;
use App\Modules\Ordenes\Domain\Models\OrdenDesarme;
use App\Modules\Predio\Contracts\UbicacionDeVehiculos;
use App\Modules\Stock\Contracts\DesarmeDelVehiculo;
use App\Modules\Stock\Contracts\DesarmeDeVehiculos;

/** La cuenta es de Stock; acá se le suma el vehículo, dónde está parado y sus órdenes abiertas. Todo en lote. */
final readonly class VehiculosMasDesarmadosPorStock implements VehiculosMasDesarmados
{
    public function __construct(
        private DesarmeDeVehiculos $desarme,
        private CasoLookup $casos,
        private UbicacionDeVehiculos $dondeEstan,
    ) {}

    public function lista(int $pagina, int $porPagina): array
    {
        $pagina = $this->desarme->masDesarmados($pagina, $porPagina);

        return ['total' => $pagina['total'], 'vehiculos' => array_values($this->armar($pagina['vehiculos']))];
    }

    public function de(array $casoIds): array
    {
        return $this->armar(array_values($this->desarme->de($casoIds)));
    }

    /**
     * @param  list<DesarmeDelVehiculo>  $cuentas
     * @return array<int, VehiculoMasDesarmado> por caso_id, en el orden recibido
     */
    private function armar(array $cuentas): array
    {
        $casoIds = array_map(static fn (DesarmeDelVehiculo $c): int => $c->casoId, $cuentas);
        if ($casoIds === []) {
            return [];
        }

        $casos = $this->casos->porIds($casoIds);
        $donde = $this->dondeEstan->actuales($casoIds);
        $abiertas = OrdenDesarme::query()->toBase()->whereIn('caso_id', $casoIds)->whereIn('estado', EstadoOrden::abiertas())
            ->groupBy('caso_id')->selectRaw('caso_id, COUNT(*) AS cantidad')->pluck('cantidad', 'caso_id');

        $filas = [];
        foreach ($cuentas as $cuenta) {
            $caso = $casos[$cuenta->casoId] ?? null;
            if ($caso === null) {
                continue;
            }
            $filas[$cuenta->casoId] = new VehiculoMasDesarmado(
                casoId: $cuenta->casoId,
                casoUuid: $caso->uuid,
                rp: $caso->rp,
                marca: $caso->marca,
                modelo: $caso->modelo,
                anio: $caso->anio,
                ubicacion: ($donde[$cuenta->casoId] ?? null)?->ubicacionNombre,
                dondeEsta: ($donde[$cuenta->casoId] ?? null)?->etiqueta,
                piezas: [
                    'total' => $cuenta->total, 'puestas' => $cuenta->puestas, 'desarmadas' => $cuenta->desarmadas,
                    'en_deposito' => $cuenta->enDeposito, 'entregadas' => $cuenta->entregadas, 'dadas_de_baja' => $cuenta->dadasDeBaja,
                ],
                porcentajeDesarmado: $cuenta->porcentaje(),
                ordenesAbiertas: (int) ($abiertas[$cuenta->casoId] ?? 0),
            );
        }

        return $filas;
    }
}
