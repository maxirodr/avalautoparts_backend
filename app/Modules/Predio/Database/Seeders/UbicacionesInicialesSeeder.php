<?php

declare(strict_types=1);

namespace App\Modules\Predio\Database\Seeders;

use App\Modules\Predio\Domain\Enums\TipoUbicacion;
use App\Modules\Predio\Domain\Models\Ubicacion;
use Illuminate\Database\Seeder;

/**
 * Las cinco ubicaciones del documento (§6.4). Idempotente: no pisa lo que el cliente editó.
 * Las funciones de cada una (vende, desarma, guarda…) las configura el cliente (E1-PRE-01).
 */
final class UbicacionesInicialesSeeder extends Seeder
{
    private const array CINCO_UBICACIONES = ['Centro', 'Ruta', 'Parque Industrial', 'Garrafas', 'La Loma'];

    public function run(): void
    {
        foreach (self::CINCO_UBICACIONES as $orden => $nombre) {
            Ubicacion::query()->firstOrCreate(
                ['nombre' => $nombre],
                ['tipo' => TipoUbicacion::Propia, 'activo' => true, 'orden' => $orden + 1],
            );
        }
    }
}
