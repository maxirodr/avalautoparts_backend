<?php

declare(strict_types=1);

namespace App\Modules\Casos\Application\Queries;

use App\Modules\Casos\Domain\Enums\CasoEstado;
use App\Modules\Casos\Domain\Models\Caso;
use App\Modules\Casos\Domain\ValueObjects\Dominio;
use Illuminate\Database\Eloquent\Builder;

/**
 * La bandeja que administración filtra todos los días (§6.1): qué entró, en qué está cada caso y cuál necesita algo.
 * Los 08 salen en la misma lista (§6.11). Sin filtro de estado muestra los que están en curso; los anulados e
 * históricos se piden.
 *
 * @phpstan-type Filtros array{estado?: list<string>, movimiento?: list<string>, tipo_caso?: list<string>, estado_pago?: list<string>, compania?: string|null, complicado?: bool|null, sin_factura?: bool, buscar?: string|null}
 */
final class BandejaDeCasosQuery
{
    /**
     * @param  Filtros  $filtros
     * @return Builder<Caso>
     */
    public function consulta(array $filtros): Builder
    {
        return $this->filtrada($filtros, $filtros['estado'] ?? [])
            ->with(['vehiculo.marca', 'vehiculo.modelo', 'compania', 'tramitador', 'documentos.tipoDocumento', 'facturas'])
            // Lo que llegó sin estar cargado espera primero; después, lo último que entró.
            ->orderByRaw('estado = ? DESC', [CasoEstado::PorIdentificar->value])
            ->orderByDesc('rp')
            ->orderByDesc('id');
    }

    /**
     * Cuántos hay en cada estado y en cada movimiento, para los filtros de arriba de la bandeja.
     *
     * @return array{estados: array<string, int>, movimientos: array<string, int>, complicados: int}
     */
    public function resumen(): array
    {
        $enCurso = $this->filtrada([], []);

        return [
            'estados' => Caso::query()->toBase()->selectRaw('estado, COUNT(*) AS total')->groupBy('estado')
                ->pluck('total', 'estado')->map(static fn (mixed $n): int => (int) $n)->all(),
            'movimientos' => $enCurso->clone()->toBase()->whereNotNull('ultimo_hito')->selectRaw('ultimo_hito, COUNT(*) AS total')
                ->groupBy('ultimo_hito')->pluck('total', 'ultimo_hito')->map(static fn (mixed $n): int => (int) $n)->all(),
            'complicados' => $enCurso->clone()->where('complicado', true)->count(),
        ];
    }

    /**
     * @param  Filtros  $filtros
     * @param  list<string>  $estados
     * @return Builder<Caso>
     */
    private function filtrada(array $filtros, array $estados): Builder
    {
        $enCurso = array_map(
            static fn (CasoEstado $e): string => $e->value,
            array_values(array_filter(CasoEstado::cases(), static fn (CasoEstado $e): bool => $e->esDeTrabajo())),
        );

        $query = Caso::query()->whereIn('estado', $estados === [] ? $enCurso : $estados);

        foreach (['movimiento' => 'ultimo_hito', 'tipo_caso' => 'tipo_caso', 'estado_pago' => 'estado_pago'] as $filtro => $columna) {
            if (($filtros[$filtro] ?? []) !== []) {
                $query->whereIn($columna, $filtros[$filtro]);
            }
        }

        if (($filtros['compania'] ?? null) !== null) {
            $query->whereHas('compania', static fn (Builder $q): Builder => $q->where('uuid', $filtros['compania']));
        }

        if (($filtros['complicado'] ?? null) !== null) {
            $query->where('complicado', $filtros['complicado']);
        }

        if ($filtros['sin_factura'] ?? false) {
            PagosQuery::sinFactura($query);
        }

        $buscar = trim((string) ($filtros['buscar'] ?? ''));

        return $buscar === '' ? $query : $this->buscando($query, $buscar);
    }

    /**
     * Por RP, dominio (como lo escriban), chasis o número de siniestro.
     *
     * @param  Builder<Caso>  $query
     * @return Builder<Caso>
     */
    private function buscando(Builder $query, string $buscar): Builder
    {
        $literal = addcslashes($buscar, '%_\\');
        $dominio = addcslashes((string) Dominio::normalizar($buscar), '%_\\');

        return $query->where(static function (Builder $q) use ($buscar, $literal, $dominio): void {
            $q->where('numero_siniestro', 'like', $literal.'%')
                ->orWhereHas('vehiculo', static fn (Builder $v): Builder => $v
                    ->where('numero_chasis', 'like', $literal.'%')
                    ->when($dominio !== '', static fn (Builder $d): Builder => $d->orWhere('dominio', 'like', $dominio.'%')));

            if (ctype_digit($buscar) && strlen($buscar) <= 9) {
                $q->orWhere('rp', (int) $buscar);
            }
        });
    }
}
