<?php

declare(strict_types=1);

namespace App\Modules\Tramites\Application\Queries;

use App\Modules\Casos\Contracts\CasoBloqueos;
use App\Modules\Casos\Contracts\DatosDeVehiculos;
use App\Modules\Tramites\Domain\Models\BajaPorDefinir;

/** Los 08 que vuelven a la baja y esperan su tipo de baja (§6.11), del más viejo al más nuevo. Son pocos: sin paginar. */
final readonly class BajasPorDefinirQuery
{
    public function __construct(
        private DatosDeVehiculos $vehiculos,
        private CasoBloqueos $bloqueos,
    ) {}

    /** @return list<array<string, mixed>> */
    public function listar(): array
    {
        $pendientes = BajaPorDefinir::query()->whereNull('tramite_id')->orderBy('id')->get()
            ->reject(fn (BajaPorDefinir $b): bool => $this->bloqueos->estaAnulado($b->caso_id));
        $vehiculos = $this->vehiculos->de(array_values($pendientes->map(static fn (BajaPorDefinir $b): int => $b->caso_id)->all()));

        return array_values($pendientes->map(static function (BajaPorDefinir $b) use ($vehiculos): array {
            $v = $vehiculos[$b->caso_id] ?? null;

            return [
                'caso_uuid' => $v?->casoUuid,
                'rp' => $v?->rp,
                'dominio' => $v?->dominio,
                'marca' => $v?->marca,
                'modelo' => $v?->modelo,
                'anio' => $v?->anio,
                'desde' => $b->created_at->toIso8601String(),
            ];
        })->all());
    }
}
