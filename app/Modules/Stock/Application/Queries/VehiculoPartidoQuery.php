<?php

declare(strict_types=1);

namespace App\Modules\Stock\Application\Queries;

use App\Modules\Casos\Contracts\DatosDeVehiculos;
use App\Modules\Predio\Contracts\UbicacionDeVehiculos;
use App\Modules\Stock\Application\Services\FilasDelDeposito;
use App\Modules\Stock\Application\Services\LugaresDeEstructuras;
use App\Modules\Stock\Domain\Enums\ConfirmacionPieza;
use App\Modules\Stock\Domain\Enums\EstadoComercialPieza;
use App\Modules\Stock\Domain\Enums\EstadoEstructura;
use App\Modules\Stock\Domain\Enums\SituacionPieza;
use App\Modules\Stock\Domain\Enums\TipoEstructura;
use App\Modules\Stock\Domain\Models\EstructuraVehiculo;
use App\Modules\Stock\Domain\Models\Pieza;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

/**
 * Las piezas de un vehículo en sus tres grupos (§6.4, D-307): sueltas, chasis y cabina —la cabina solo en camioneta y
 * camión—, con dónde está cada parte. Y la lista de partes guardadas, que es como el depósito ve los vehículos partidos.
 */
final readonly class VehiculoPartidoQuery
{
    public function __construct(
        private DatosDeVehiculos $vehiculos,
        private UbicacionDeVehiculos $dondeEstan,
        private LugaresDeEstructuras $lugares,
        private FilasDelDeposito $filas,
    ) {}

    /** @return array<string, mixed> */
    public function delVehiculo(int $casoId): array
    {
        $vehiculo = $this->vehiculos->de([$casoId])[$casoId] ?? null;
        $partes = EstructuraVehiculo::query()->where('caso_id', $casoId)->orderBy('id')->get()->keyBy('id');
        $piezas = Pieza::query()->with(['estanteria', 'estructura'])->where('caso_id', $casoId)
            ->where('confirmacion', '!=', ConfirmacionPieza::Descartada)
            ->where('estado_comercial', '!=', EstadoComercialPieza::Vendida)
            ->whereNotIn('situacion', [SituacionPieza::Entregada, SituacionPieza::Compactada, SituacionPieza::DadaDeBaja])
            ->orderBy('pieza_catalogo_id')->orderBy('id')->get();

        $grupo = fn (?TipoEstructura $tipo): array => $this->filas->de($piezas->filter(
            static fn (Pieza $p): bool => ($partes[$p->estructura_id] ?? null)?->tipo === $tipo,
        )->values());
        $llevaCabina = TipoEstructura::aplicaCabina($vehiculo?->tipoVehiculo);

        return [
            'vehiculo' => [
                'uuid' => $vehiculo?->casoUuid,
                'rp' => $vehiculo?->rp,
                'dominio' => $vehiculo?->dominio,
                'marca' => $vehiculo?->marca,
                'modelo' => $vehiculo?->modelo,
                'anio' => $vehiculo?->anio,
                'tipo_vehiculo' => $vehiculo?->tipoVehiculo,
                // Del vehículo entero; partido, cada parte tiene la suya.
                'ubicacion' => $partes->isEmpty() ? $this->dondeEstan->actual($casoId)?->etiqueta : null,
            ],
            'partido' => $partes->isNotEmpty(),
            'lleva_cabina' => $llevaCabina,
            'estructuras' => $this->presentar($partes->values()),
            'grupos' => [
                'sueltas' => $grupo(null),
                'chasis' => $grupo(TipoEstructura::Chasis),
                'cabina' => $llevaCabina ? $grupo(TipoEstructura::Cabina) : null,
            ],
        ];
    }

    /**
     * Las partes guardadas, de la más vieja a la más nueva. Con `ubicacionId`, las que están en ese lugar.
     *
     * @return LengthAwarePaginator<int, array<string, mixed>>
     */
    public function guardadas(int $porPagina, ?int $ubicacionId = null): LengthAwarePaginator
    {
        $consulta = EstructuraVehiculo::query()->where('estado', EstadoEstructura::Guardada)->orderBy('partido_at')->orderBy('id');
        if ($ubicacionId !== null) {
            $todas = array_values($consulta->pluck('id')->map(fn (mixed $id): int => (int) $id)->all());
            $ahi = array_keys(array_filter($this->lugares->de($todas), static fn ($lugar): bool => $lugar->ubicacionId === $ubicacionId));
            $consulta->whereKey($ahi);
        }
        $pagina = $consulta->paginate($porPagina);

        return $pagina->setCollection(collect($this->presentar($pagina->getCollection())));
    }

    /**
     * @param  Collection<int, EstructuraVehiculo>  $partes
     * @return list<array<string, mixed>>
     */
    private function presentar(Collection $partes): array
    {
        $ids = array_values($partes->pluck('id')->all());
        $lugares = $this->lugares->de($ids);
        $etiquetas = $this->lugares->etiquetas($lugares);
        $vehiculos = $this->vehiculos->de(array_values($partes->pluck('caso_id')->unique()->all()));
        $puestas = Pieza::query()->whereIn('estructura_id', $ids)->where('confirmacion', '!=', ConfirmacionPieza::Descartada)
            ->groupBy('estructura_id')->selectRaw('estructura_id, COUNT(*) as n')->pluck('n', 'estructura_id');

        return array_values($partes->map(function (EstructuraVehiculo $parte) use ($lugares, $etiquetas, $vehiculos, $puestas): array {
            $vehiculo = $vehiculos[$parte->caso_id] ?? null;
            $lugar = $lugares[$parte->id] ?? null;

            return [
                'uuid' => $parte->uuid,
                'tipo' => $parte->tipo->value,
                'estado' => $parte->estado->value,
                'rp' => $vehiculo?->rp,
                'caso_uuid' => $vehiculo?->casoUuid,
                'vehiculo' => $vehiculo === null ? null : trim(implode(' ', array_filter([$vehiculo->marca, $vehiculo->modelo, $vehiculo->anio === null ? null : (string) $vehiculo->anio]))),
                'ubicacion' => $etiquetas[$parte->id] ?? LugaresDeEstructuras::SIN_UBICACION,
                'en_deposito' => $lugar?->estanteriaId !== null,
                'desde' => $lugar?->desde->format(DATE_ATOM),
                'piezas_puestas' => (int) ($puestas[$parte->id] ?? 0),
                'partido_at' => $parte->partido_at->toIso8601String(),
            ];
        })->all());
    }
}
