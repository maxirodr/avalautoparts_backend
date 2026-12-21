<?php

declare(strict_types=1);

namespace App\Modules\Casos\Application\Actions;

use App\Modules\Casos\Application\Services\FotosDelVehiculo;
use App\Modules\Casos\Domain\Models\Caso;
use App\Modules\Casos\Domain\Models\FotoCaso;
use App\Modules\Casos\Events\FotosDelCasoCambiadas;
use App\Shared\Archivos\AlmacenArchivos;
use App\Shared\Archivos\Archivo;
use App\Shared\Archivos\Fotos\ProcesadorFotos;
use App\Shared\Archivos\Fotos\Recorte;
use App\Shared\Auth\Actor;
use App\Shared\Exceptions\ReglaDeNegocioException;
use Illuminate\Support\Facades\DB;

/** Volver a encuadrar la foto desde la original (§6.1, DM-19). Sin recorte, vuelve a quedar centrada sobre blanco. */
final readonly class ReencuadrarFotoAction
{
    public function __construct(
        private AlmacenArchivos $almacen,
        private ProcesadorFotos $procesador,
        private FotosDelVehiculo $fotos,
    ) {}

    public function execute(string $casoUuid, string $fotoUuid, ?Recorte $recorte, Actor $actor): FotoCaso
    {
        return DB::transaction(function () use ($casoUuid, $fotoUuid, $recorte, $actor): FotoCaso {
            $caso = Caso::query()->where('uuid', $casoUuid)->lockForUpdate()->firstOrFail();
            $foto = FotoCaso::query()->where('uuid', $fotoUuid)->where('caso_id', $caso->id)->firstOrFail();
            $original = $foto->archivo_original_id === null ? null : Archivo::query()->find($foto->archivo_original_id);

            if ($original === null) {
                throw new ReglaDeNegocioException('foto_original_purgada', 'La foto original ya no está guardada. Para encuadrarla de nuevo, subila otra vez.');
            }

            $procesada = $this->procesador->a3x2($this->almacen->contenido($original), $original->mime, $recorte);
            $version = $this->fotos->guardarVersion3x2($caso, $original, $procesada, $actor->userId());
            $foto->update(['archivo_id' => $version->id, 'updated_by' => $actor->userId()]);
            event(new FotosDelCasoCambiadas($caso->id));

            return $foto;
        });
    }
}
