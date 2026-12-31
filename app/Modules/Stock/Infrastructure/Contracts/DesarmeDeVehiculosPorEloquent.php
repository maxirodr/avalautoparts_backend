<?php

declare(strict_types=1);

namespace App\Modules\Stock\Infrastructure\Contracts;

use App\Modules\Stock\Contracts\DesarmeDelVehiculo;
use App\Modules\Stock\Contracts\DesarmeDeVehiculos;
use App\Modules\Stock\Domain\Enums\ConfirmacionPieza;
use App\Modules\Stock\Domain\Enums\EstadoCompactacion;
use App\Modules\Stock\Domain\Enums\SituacionPieza;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use stdClass;

/** Una sola consulta agrupada sobre `piezas`: nada se guarda aparte, la lista sale de lo cargado. */
final class DesarmeDeVehiculosPorEloquent implements DesarmeDeVehiculos
{
    public function masDesarmados(int $pagina, int $porPagina): array
    {
        // El marcado listo para compactar «sale de la lista de vehículos para desarmar» (§6.4): entero, o la parte marcada.
        $aMedioDesarmar = fn (): Builder => $this->cuenta()
            ->whereNotExists(static fn (Builder $marca): Builder => $marca->from('compactaciones')
                ->whereColumn('compactaciones.caso_id', 'piezas.caso_id')
                ->where('compactaciones.estado', EstadoCompactacion::Marcada->value)
                ->where(static fn (Builder $q): Builder => $q->whereNull('compactaciones.estructura_id')->orWhereColumn('compactaciones.estructura_id', 'piezas.estructura_id')))
            ->havingRaw('puestas > 0 AND puestas < total');

        return [
            'total' => DB::query()->fromSub($aMedioDesarmar(), 'vehiculos')->count(),
            'vehiculos' => array_values($aMedioDesarmar()
                ->orderByRaw('(total - puestas) / total DESC')->orderBy('puestas')->orderBy('caso_id')
                ->forPage(max(1, $pagina), $porPagina)->get()
                ->map(self::dato(...))->all()),
        ];
    }

    public function de(array $casoIds): array
    {
        if ($casoIds === []) {
            return [];
        }

        return $this->cuenta()->whereIn('caso_id', $casoIds)->get()
            ->mapWithKeys(static fn (stdClass $fila): array => [(int) $fila->caso_id => self::dato($fila)])->all();
    }

    private function cuenta(): Builder
    {
        $cuantas = static fn (SituacionPieza ...$situaciones): string => 'CAST(COALESCE(SUM(situacion IN ('
            .implode(',', array_map(static fn (SituacionPieza $s): string => "'{$s->value}'", $situaciones)).')), 0) AS UNSIGNED)';

        return DB::table('piezas')
            ->whereNotNull('caso_id')
            ->where('confirmacion', '!=', ConfirmacionPieza::Descartada->value)
            // El vehículo compactado ya no está: no hay nada que terminar de desarmar.
            ->where('situacion', '!=', SituacionPieza::Compactada->value)
            ->groupBy('caso_id')
            ->selectRaw('caso_id, COUNT(*) AS total')
            ->selectRaw($cuantas(SituacionPieza::Puesta).' AS puestas')
            ->selectRaw($cuantas(SituacionPieza::Desarmada).' AS desarmadas')
            ->selectRaw($cuantas(SituacionPieza::EnEstanteria, SituacionPieza::EnTransito).' AS en_deposito')
            ->selectRaw($cuantas(SituacionPieza::Entregada).' AS entregadas')
            ->selectRaw($cuantas(SituacionPieza::DadaDeBaja).' AS dadas_de_baja');
    }

    private static function dato(stdClass $fila): DesarmeDelVehiculo
    {
        return new DesarmeDelVehiculo(
            casoId: (int) $fila->caso_id,
            total: (int) $fila->total,
            puestas: (int) $fila->puestas,
            desarmadas: (int) $fila->desarmadas,
            enDeposito: (int) $fila->en_deposito,
            entregadas: (int) $fila->entregadas,
            dadasDeBaja: (int) $fila->dadas_de_baja,
        );
    }
}
