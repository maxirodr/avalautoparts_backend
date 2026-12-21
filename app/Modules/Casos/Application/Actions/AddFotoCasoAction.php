<?php

declare(strict_types=1);

namespace App\Modules\Casos\Application\Actions;

use App\Modules\Casos\Application\Data\ArchivoSubido;
use App\Modules\Casos\Application\Services\FotosDelVehiculo;
use App\Modules\Casos\Domain\Enums\OrigenFoto;
use App\Modules\Casos\Domain\Models\Caso;
use App\Modules\Casos\Domain\Models\FotoCaso;
use App\Modules\Casos\Events\FotosDelCasoCambiadas;
use App\Shared\Archivos\Fotos\ProcesadorFotos;
use App\Shared\Archivos\Fotos\Recorte;
use Illuminate\Support\Facades\DB;

/**
 * Suma una foto del vehículo (§6.1): sin tope, queda en relación 3×2 (recortada con el encuadre elegido o centrada
 * sobre fondo blanco), con el peso bajado y sin los metadatos del celular. La original se guarda un tiempo para
 * volver a encuadrar (DM-19). La misma foto dos veces devuelve la que ya estaba.
 */
final readonly class AddFotoCasoAction
{
    public function __construct(
        private ProcesadorFotos $procesador,
        private FotosDelVehiculo $fotos,
    ) {}

    public function execute(
        string $casoUuid,
        ArchivoSubido $subido,
        OrigenFoto $origen,
        ?int $subidoPor,
        ?Recorte $recorte = null,
        ?int $recepcionId = null,
    ): FotoCaso {
        $procesada = $this->procesador->a3x2($subido->contenido, $subido->mime, $recorte);

        return DB::transaction(function () use ($casoUuid, $subido, $procesada, $origen, $subidoPor, $recepcionId): FotoCaso {
            $caso = Caso::query()->where('uuid', $casoUuid)->lockForUpdate()->firstOrFail();
            $original = $this->fotos->guardarOriginal($caso, $subido, $procesada, $subidoPor);

            $existente = FotoCaso::query()->where(['caso_id' => $caso->id, 'archivo_original_id' => $original->id])->first();
            if ($existente !== null) {
                return $existente;
            }

            $version = $this->fotos->guardarVersion3x2($caso, $original, $procesada, $subidoPor);

            // La original ya se purgó y volvieron a subir la misma foto: la 3×2 es idéntica.
            $existente = FotoCaso::query()->where(['caso_id' => $caso->id, 'archivo_id' => $version->id])->first();
            if ($existente !== null) {
                $existente->update(['archivo_original_id' => $original->id]);

                return $existente;
            }

            event(new FotosDelCasoCambiadas($caso->id));

            return FotoCaso::query()->create([
                'caso_id' => $caso->id,
                'archivo_id' => $version->id,
                'archivo_original_id' => $original->id,
                'origen' => $origen,
                'recepcion_id' => $recepcionId,
                'orden' => (int) FotoCaso::query()->where('caso_id', $caso->id)->max('orden') + 1,
                'created_by' => $subidoPor,
                'updated_by' => $subidoPor,
            ]);
        });
    }
}
