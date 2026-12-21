<?php

declare(strict_types=1);

namespace App\Modules\Avisos\Database\Seeders;

use App\Modules\Avisos\Domain\Enums\Canal;
use App\Modules\Avisos\Domain\Models\PlantillaAviso;
use Illuminate\Database\Seeder;

/**
 * El texto inicial del reiterativo (§6.3): mínimo y neutro, para que Aval lo edite. Correrlo de nuevo no pisa lo editado.
 * Variables: `{rp}`, `{dominio}`.
 */
final class PlantillasDelEnteSeeder extends Seeder
{
    public function run(): void
    {
        PlantillaAviso::query()->firstOrCreate(['tipo_aviso' => 'reiterativo_baja', 'canal' => Canal::Email], [
            'destinatario' => 'ente',
            'nombre' => 'Reiterativo de la baja al registro',
            'asunto' => 'Reiteramos el envío: trámite de baja del dominio {dominio}',
            'cuerpo' => 'Reiteramos el envío de la documentación adjunta, correspondiente al trámite de baja del dominio {dominio}.',
            'activo' => true,
        ]);
    }
}
