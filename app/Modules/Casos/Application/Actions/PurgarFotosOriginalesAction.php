<?php

declare(strict_types=1);

namespace App\Modules\Casos\Application\Actions;

use App\Modules\Casos\Application\Services\FotosDelVehiculo;
use App\Modules\Casos\Contracts\CasosParametro;
use App\Modules\Casos\Domain\Models\FotoCaso;
use App\Shared\Archivos\AlmacenArchivos;
use App\Shared\Archivos\Archivo;
use App\Shared\Parametros\Parametros;
use Illuminate\Support\Facades\DB;

/** Pasado el plazo configurado, de cada foto queda solo la 3×2 (DM-19, ADR-007 §4). */
final readonly class PurgarFotosOriginalesAction
{
    public function __construct(
        private Parametros $parametros,
        private AlmacenArchivos $almacen,
    ) {}

    /** @return int cuántas originales se borraron */
    public function execute(): int
    {
        $limite = now()->subDays($this->parametros->dias(CasosParametro::FotosOriginalDias));
        $purgadas = 0;

        Archivo::query()->where('tipo', FotosDelVehiculo::ORIGINAL)->where('created_at', '<', $limite)
            ->lazyById(200)
            ->each(function (Archivo $original) use (&$purgadas): void {
                DB::transaction(static function () use ($original): void {
                    FotoCaso::query()->where('archivo_original_id', $original->id)->update(['archivo_original_id' => null]);
                    Archivo::query()->where('derivado_de_id', $original->id)->update(['derivado_de_id' => null]);
                    $original->delete();
                });
                $this->almacen->borrarContenido($original);
                $purgadas++;
            });

        return $purgadas;
    }
}
