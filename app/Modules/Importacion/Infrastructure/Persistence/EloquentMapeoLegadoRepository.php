<?php

declare(strict_types=1);

namespace App\Modules\Importacion\Infrastructure\Persistence;

use App\Modules\Importacion\Domain\Models\MapeoLegado;
use App\Modules\Importacion\Domain\Ports\MapeoLegadoRepository;

final class EloquentMapeoLegadoRepository implements MapeoLegadoRepository
{
    public function idDestino(string $entidadOrigen, string $idOrigen): ?int
    {
        $id = MapeoLegado::query()
            ->where('sistema', MapeoLegado::SISTEMA_ACTUAL)
            ->where('entidad_origen', $entidadOrigen)
            ->where('id_origen', $idOrigen)
            ->value('id_destino');

        return $id === null ? null : (int) $id;
    }

    public function registrar(string $entidadOrigen, string $idOrigen, string $entidadDestino, int $idDestino, int $importacionId): void
    {
        MapeoLegado::query()->create([
            'sistema' => MapeoLegado::SISTEMA_ACTUAL,
            'entidad_origen' => $entidadOrigen,
            'id_origen' => $idOrigen,
            'entidad_destino' => $entidadDestino,
            'id_destino' => $idDestino,
            'importacion_id' => $importacionId,
        ]);
    }
}
