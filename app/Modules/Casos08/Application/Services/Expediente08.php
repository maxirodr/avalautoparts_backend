<?php

declare(strict_types=1);

namespace App\Modules\Casos08\Application\Services;

use App\Modules\Casos\Contracts\CasoLookup;
use App\Modules\Casos\Contracts\CircuitoDel08;
use App\Modules\Casos08\Application\Data\Comprobante;
use App\Modules\Casos08\Domain\Models\Caso08;
use App\Shared\Archivos\AlmacenArchivos;
use App\Shared\Archivos\ArchivoNuevo;
use App\Shared\Exceptions\ReglaDeNegocioException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\DB;

/** Un 08 es un expediente por vehículo (§6.11): lo abre con candado para trabajarlo y le guarda sus comprobantes. */
final readonly class Expediente08
{
    public function __construct(
        private CasoLookup $casos,
        private AlmacenArchivos $archivos,
        private CircuitoDel08 $circuito,
    ) {}

    public function buscar(string $casoUuid): Caso08
    {
        $caso = $this->casos->porUuid($casoUuid);

        return Caso08::query()->find($caso?->id) ?? throw (new ModelNotFoundException)->setModel(Caso08::class, [$casoUuid]);
    }

    /**
     * Trabaja un expediente abierto, en una transacción.
     *
     * @param  callable(Caso08): void  $hacer
     */
    public function trabajar(string $casoUuid, callable $hacer): void
    {
        $id = $this->buscar($casoUuid)->caso_id;

        DB::transaction(static function () use ($id, $hacer): void {
            $expediente = Caso08::query()->whereKey($id)->lockForUpdate()->firstOrFail();

            if ($expediente->cerrado_at !== null) {
                throw new ReglaDeNegocioException('expediente_cerrado', 'Este 08 ya está cerrado.');
            }

            if ($expediente->decidido_desarmar_at !== null) {
                throw new ReglaDeNegocioException('expediente_en_baja', 'Este vehículo volvió al circuito de baja.');
            }

            $hacer($expediente);
        });
    }

    /** El caso queda abierto y a la vista hasta que el título cambia de nombre y no falta ningún trámite. */
    public function cerrarSiTermino(Caso08 $e, int $actorId): void
    {
        if ($e->estaTerminado()) {
            $e->update(['cerrado_at' => now(), 'updated_by' => $actorId]);
            $this->circuito->cerrar($e->caso_id, 'Transferido al comprador, sin trámites pendientes', $actorId);
        }
    }

    public function guardar(string $casoUuid, Comprobante $comprobante, int $actorId): int
    {
        if (! in_array($comprobante->mime, Comprobante::MIMES, true)) {
            throw new ReglaDeNegocioException('documento_formato', 'El comprobante tiene que ser un PDF o una imagen JPG o PNG.');
        }

        return $this->archivos->guardar(new ArchivoNuevo(
            contenido: $comprobante->contenido,
            mime: $comprobante->mime,
            tipo: 'comprobante_08',
            propietarioModulo: 'casos08',
            propietarioTipo: 'caso',
            propietarioUuid: $casoUuid,
            nombreOriginal: $comprobante->nombreOriginal,
            subidoPor: $actorId,
        ))->id;
    }
}
