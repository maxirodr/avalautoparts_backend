<?php

declare(strict_types=1);

namespace App\Modules\Stock\Application\Actions;

use App\Modules\Stock\Application\Services\FilasDelMostrador;
use App\Modules\Stock\Domain\Models\MostradorPieza;
use App\Modules\Stock\Domain\Models\Pieza;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

/**
 * Rehace desde la fuente las filas del mostrador (ADR-008 §2). Idempotente por construcción: repetirla o correrla
 * en otro orden deja lo mismo. Devuelve cuántas filas cambiaron, que es lo que mira `mostrador:verificar`.
 */
final readonly class ProyectarPiezaEnMostrador
{
    private const int LOTE = 500;

    public function __construct(private FilasDelMostrador $filas) {}

    public function pieza(int $piezaId): int
    {
        return $this->proyectar(Pieza::query()->whereKey($piezaId));
    }

    public function vehiculo(int $casoId): int
    {
        return $this->proyectar(Pieza::query()->where('caso_id', $casoId));
    }

    public function todas(): int
    {
        return $this->proyectar(Pieza::query());
    }

    /** @param  Builder<Pieza>  $consulta */
    private function proyectar(Builder $consulta): int
    {
        $cambios = 0;
        $ids = $consulta->toBase()->select('id');

        $ids->chunkById(self::LOTE, function ($lote) use (&$cambios): void {
            $cambios += $this->lote(array_values($lote->pluck('id')->map(fn (mixed $id): int => (int) $id)->all()));
        });

        return $cambios;
    }

    /** @param  list<int>  $piezaIds */
    private function lote(array $piezaIds): int
    {
        return DB::transaction(function () use ($piezaIds): int {
            // El candado sobre la pieza ordena a dos proyecciones simultáneas: la última lee lo último.
            $filas = $this->filas->de(Pieza::query()->whereKey($piezaIds)->orderBy('id')->lockForUpdate()->get());
            $actuales = MostradorPieza::query()->whereIn('pieza_id', $piezaIds)->pluck('version_fuente', 'pieza_id')->all();

            $sobran = array_values(array_diff(array_keys($actuales), array_keys($filas)));
            if ($sobran !== []) {
                MostradorPieza::query()->whereIn('pieza_id', $sobran)->delete();
            }

            $ahora = CarbonImmutable::now();
            $distintas = array_filter($filas, fn (array $fila): bool => (int) ($actuales[$fila['pieza_id']] ?? -1) !== $fila['version_fuente']);
            if ($distintas !== []) {
                MostradorPieza::query()->upsert(
                    array_values(array_map(fn (array $fila): array => $fila + ['proyectado_at' => $ahora], $distintas)),
                    ['pieza_id'],
                );
            }

            return count($sobran) + count($distintas);
        }, attempts: 3);
    }
}
