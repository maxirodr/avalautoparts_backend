<?php

declare(strict_types=1);

namespace App\Modules\Casos\Application\Actions;

use App\Modules\Casos\Application\Data\ArchivoSubido;
use App\Modules\Casos\Domain\Enums\OrigenFoto;
use App\Modules\Casos\Domain\Models\Caso;
use App\Modules\Casos\Domain\Models\FotoCaso;
use App\Modules\Casos\Domain\Ports\ProcesadorFotos;
use App\Shared\Archivos\AlmacenArchivos;
use App\Shared\Archivos\ArchivoNuevo;
use App\Shared\Auth\Actor;
use Illuminate\Support\Facades\DB;

/**
 * Suma una foto del vehículo (§6.1): sin tope, queda en relación 3×2 (centrada sobre fondo blanco si no lo estaba),
 * con el peso bajado y sin los metadatos del celular. La original se guarda para volver a encuadrar (DM-19).
 * La misma foto dos veces devuelve la que ya estaba.
 */
final readonly class AddFotoCasoAction
{
    public function __construct(
        private ProcesadorFotos $procesador,
        private AlmacenArchivos $archivos,
    ) {}

    public function execute(string $casoUuid, ArchivoSubido $subido, OrigenFoto $origen, Actor $actor): FotoCaso
    {
        $procesada = $this->procesador->a3x2($subido->contenido, $subido->mime);

        return DB::transaction(function () use ($casoUuid, $subido, $procesada, $origen, $actor): FotoCaso {
            $caso = Caso::query()->where('uuid', $casoUuid)->lockForUpdate()->firstOrFail();
            $propietario = ['propietarioModulo' => 'casos', 'propietarioTipo' => 'caso', 'propietarioUuid' => $caso->uuid];

            $original = $this->archivos->guardar(new ArchivoNuevo(
                ...$propietario,
                contenido: $subido->contenido, mime: $subido->mime, tipo: 'foto_vehiculo_original', nombreOriginal: $subido->nombreOriginal,
                subidoPor: $actor->userId(), ancho: $procesada->anchoOriginal, alto: $procesada->altoOriginal,
            ));

            $existente = FotoCaso::query()->where(['caso_id' => $caso->id, 'archivo_original_id' => $original->id])->first();
            if ($existente !== null) {
                return $existente;
            }

            $foto3x2 = $this->archivos->guardar(new ArchivoNuevo(
                ...$propietario,
                contenido: $procesada->contenido, mime: $procesada->mime, tipo: 'foto_vehiculo', nombreOriginal: null,
                subidoPor: $actor->userId(), ancho: $procesada->ancho, alto: $procesada->alto, derivadoDeId: $original->id,
            ));

            return FotoCaso::query()->create([
                'caso_id' => $caso->id,
                'archivo_id' => $foto3x2->id,
                'archivo_original_id' => $original->id,
                'origen' => $origen,
                'orden' => (int) FotoCaso::query()->where('caso_id', $caso->id)->max('orden') + 1,
                'created_by' => $actor->userId(),
                'updated_by' => $actor->userId(),
            ]);
        });
    }
}
