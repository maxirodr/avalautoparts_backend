<?php

declare(strict_types=1);

namespace App\Modules\Stock\Application\Queries;

use App\Modules\Predio\Contracts\FuncionUbicacion;
use App\Modules\Predio\Contracts\UbicacionDeEstructuras;
use App\Modules\Predio\Contracts\Ubicaciones;
use App\Modules\Stock\Domain\Enums\SituacionPieza;
use App\Modules\Stock\Domain\Models\Estanteria;
use App\Modules\Stock\Domain\Models\Pieza;

/**
 * Los depósitos de autopartes con sus estanterías y lo libre de cada una (§6.4). Libres = capacidad − piezas
 * en el estante − partes de vehículos partidos guardadas ahí (el chasis ocupa su lugar, D-288). Sin capacidad, no
 * se informan libres.
 */
final readonly class DepositosQuery
{
    public function __construct(
        private Ubicaciones $ubicaciones,
        private UbicacionDeEstructuras $estructuras,
    ) {}

    /** @return list<array{uuid: string, nombre: string, estanterias: list<array{uuid: string, nombre: string, tipo: string, capacidad: int|null, ocupadas: int, libres: int|null, activo: bool}>}> */
    public function todos(): array
    {
        $depositos = $this->ubicaciones->conFuncion(FuncionUbicacion::GuardaAutopartes);
        $ids = array_map(fn ($d): int => $d->id, $depositos);

        $estanterias = Estanteria::query()->whereIn('ubicacion_id', $ids)->orderBy('nombre')->get()->groupBy('ubicacion_id');
        /** @var array<int, int> $ocupadas */
        $ocupadas = Pieza::query()
            ->where('situacion', SituacionPieza::EnEstanteria)
            ->whereIn('estanteria_id', Estanteria::query()->select('id')->whereIn('ubicacion_id', $ids))
            ->groupBy('estanteria_id')
            ->selectRaw('estanteria_id, COUNT(*) as n')
            ->pluck('n', 'estanteria_id')
            ->map(fn (mixed $n): int => (int) $n)
            ->all();
        $partes = $this->estructuras->guardadasPorEstanteria(array_values($estanterias->flatten()->pluck('id')->all()));

        $resultado = [];
        foreach ($depositos as $deposito) {
            $resultado[] = [
                'uuid' => $deposito->uuid,
                'nombre' => $deposito->nombre,
                'estanterias' => array_values(($estanterias[$deposito->id] ?? collect())->map(function (Estanteria $e) use ($ocupadas, $partes): array {
                    $n = ($ocupadas[$e->id] ?? 0) + ($partes[$e->id] ?? 0);

                    return [
                        'uuid' => $e->uuid,
                        'nombre' => $e->nombre,
                        'tipo' => $e->tipo->value,
                        'capacidad' => $e->capacidad,
                        'ocupadas' => $n,
                        'libres' => $e->capacidad === null ? null : max($e->capacidad - $n, 0),
                        'activo' => $e->activo,
                    ];
                })->all()),
            ];
        }

        return $resultado;
    }
}
