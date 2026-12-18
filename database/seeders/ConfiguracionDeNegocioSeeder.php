<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Shared\Etiquetas\SincronizarEtiquetas;
use App\Shared\Parametros\SincronizarParametros;
use Illuminate\Database\Seeder;

/** Parámetros y palabras de los estados que declaran los módulos. Idempotente: corre en cada deploy. */
final class ConfiguracionDeNegocioSeeder extends Seeder
{
    public function run(SincronizarParametros $parametros, SincronizarEtiquetas $etiquetas): void
    {
        $parametros->execute();
        $etiquetas->execute();
    }
}
