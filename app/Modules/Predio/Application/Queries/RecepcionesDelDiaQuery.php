<?php

declare(strict_types=1);

namespace App\Modules\Predio\Application\Queries;

use App\Models\User;
use App\Modules\Casos\Contracts\DatosDeVehiculos;
use App\Modules\Casos\Contracts\DatosVehiculo;
use App\Modules\Predio\Contracts\UbicacionDeVehiculos;
use App\Modules\Predio\Domain\Models\Recepcion;
use App\Shared\Calendario\CalendarioHabil;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;

/**
 * La lista de recepciones que administración controla a diario (§6.2): qué entró ese día, quién lo recibió, dónde quedó,
 * qué comentó y qué diferencias marcó. El día es el de acá, no el del servidor.
 */
final readonly class RecepcionesDelDiaQuery
{
    public function __construct(
        private DatosDeVehiculos $vehiculos,
        private UbicacionDeVehiculos $lugares,
    ) {}

    /** @return LengthAwarePaginator<int, array<string, mixed>> */
    public function de(CarbonImmutable $dia, int $porPagina): LengthAwarePaginator
    {
        $desde = $dia->shiftTimezone(CalendarioHabil::ZONA_HORARIA)->startOfDay();

        return $this->pagina(Recepcion::query()
            ->where('recibida_at', '>=', $desde->utc())
            ->where('recibida_at', '<', $desde->addDay()->utc()), $porPagina);
    }

    /**
     * Los que llegaron sin estar cargados y siguen así, para que no quede ninguno olvidado (§6.2).
     *
     * @return LengthAwarePaginator<int, array<string, mixed>>
     */
    public function sinIdentificar(int $porPagina): LengthAwarePaginator
    {
        return $this->pagina(Recepcion::query()->where('por_identificar', true)->whereNull('identificada_at'), $porPagina);
    }

    /**
     * @param  Builder<Recepcion>  $recepciones
     * @return LengthAwarePaginator<int, array<string, mixed>>
     */
    private function pagina(Builder $recepciones, int $porPagina): LengthAwarePaginator
    {
        $pagina = $recepciones->withCount('diferencias')
            ->orderByDesc('recibida_at')->orderByDesc('id')
            ->paginate($porPagina);

        $casoIds = array_values($pagina->getCollection()->pluck('caso_id')->all());
        $vehiculos = $this->vehiculos->de($casoIds);
        $lugares = $this->lugares->actuales($casoIds);
        $personas = User::query()->whereKey($pagina->getCollection()->pluck('recibida_por')->unique()->all())->pluck('name', 'id');

        return $pagina->through(fn (Recepcion $recepcion): array => $this->renglon(
            $recepcion,
            $vehiculos[$recepcion->caso_id] ?? null,
            ($lugares[$recepcion->caso_id] ?? null)?->etiqueta,
            $personas[$recepcion->recibida_por] ?? null,
        ));
    }

    /** @return array<string, mixed> */
    private function renglon(Recepcion $recepcion, ?DatosVehiculo $vehiculo, ?string $ubicacion, ?string $receptor): array
    {
        return [
            'uuid' => $recepcion->uuid,
            'recibida_at' => $recepcion->recibida_at->toIso8601String(),
            'recibida_por' => $receptor,
            'vehiculo' => [
                'uuid' => $vehiculo?->casoUuid,
                'rp' => $vehiculo?->rp,
                'dominio' => $vehiculo?->dominio,
                'marca' => $vehiculo?->marca,
                'modelo' => $vehiculo?->modelo,
            ],
            'ubicacion' => $ubicacion,
            'apto' => $recepcion->apto,
            'motivo_no_apto' => $recepcion->motivo_no_apto,
            'falta_identificar' => $recepcion->por_identificar && $recepcion->identificada_at === null,
            'comentario' => $recepcion->comentario,
            'diferencias' => (int) $recepcion->getAttribute('diferencias_count'),
        ];
    }
}
