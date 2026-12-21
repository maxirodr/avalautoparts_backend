<?php

declare(strict_types=1);

namespace App\Modules\Tramites\Application\Actions;

use App\Modules\Casos\Contracts\CasoLookup;
use App\Modules\Casos\Contracts\CasoResumen;
use App\Modules\Tramites\Application\Data\ResultadoDelListado;
use App\Modules\Tramites\Domain\Models\Tramite;
use App\Modules\Tramites\Domain\Planillas\Listado\BajaConcluida;
use App\Modules\Tramites\Domain\Planillas\Listado\LectorDeListado;
use App\Modules\Tramites\Domain\Planillas\Listado\ListadoDeBajas;
use App\Modules\Tramites\Domain\Planillas\Listado\ListadoIlegible;
use App\Shared\Auth\Actor;
use App\Shared\Calendario\CalendarioHabil;
use App\Shared\Exceptions\ReglaDeNegocioException;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * Se sube el listado del día y de ahí salen las fechas de fin de trámite y sus alarmas (§6.3), en una sola operación.
 * No pisa una fecha que ya estaba distinta: la muestra. Subirlo dos veces no cambia nada.
 */
final readonly class ImportFechasFinAction
{
    public function __construct(
        private LectorDeListado $lector,
        private ListadoDeBajas $listado,
        private CasoLookup $casos,
        private SetFechaFinTramiteAction $cargar,
    ) {}

    /** @return list<ResultadoDelListado> */
    public function execute(string $ruta, string $extension, Actor $actor): array
    {
        try {
            $bajas = $this->listado->leer($this->lector->filas($ruta, $extension));
        } catch (ListadoIlegible $e) {
            throw new ReglaDeNegocioException('listado_ilegible', $e->getMessage());
        }

        if ($bajas === []) {
            throw new ReglaDeNegocioException('listado_sin_dominios', 'No se encontró ningún dominio en el archivo.');
        }

        return DB::transaction(fn (): array => array_map(fn (BajaConcluida $baja): ResultadoDelListado => $this->una($baja, $actor), $bajas));
    }

    private function una(BajaConcluida $baja, Actor $actor): ResultadoDelListado
    {
        $resultado = static fn (string $cual, ?Tramite $t = null): ResultadoDelListado => new ResultadoDelListado(
            $baja->fila, $baja->dominio, $baja->fechaFin?->toDateString(), $cual, $t?->uuid, $t?->fecha_fin_tramite?->toDateString(),
        );

        if ($baja->fechaFin === null) {
            return $resultado(ResultadoDelListado::SIN_FECHA);
        }

        if ($baja->fechaFin->toDateString() > CarbonImmutable::now(CalendarioHabil::ZONA_HORARIA)->toDateString()) {
            return $resultado(ResultadoDelListado::FECHA_FUTURA);
        }

        $casoIds = array_map(static fn (CasoResumen $c): int => $c->id, $this->casos->porDominio($baja->dominio));
        $tramites = Tramite::query()->whereIn('caso_id', $casoIds)->whereNull('caso_anulado_at')->get();
        $tramite = $tramites->first();

        return match (true) {
            $tramite === null => $resultado(ResultadoDelListado::SIN_TRAMITE),
            $tramites->count() > 1 => $resultado(ResultadoDelListado::VARIOS_TRAMITES),
            $tramite->fecha_fin_tramite === null => $resultado(ResultadoDelListado::CARGADA, $this->cargar->execute($tramite->uuid, $baja->fechaFin, $actor)),
            $tramite->fecha_fin_tramite->toDateString() === $baja->fechaFin->toDateString() => $resultado(ResultadoDelListado::YA_ESTABA, $tramite),
            default => $resultado(ResultadoDelListado::OTRA_FECHA, $tramite),
        };
    }
}
