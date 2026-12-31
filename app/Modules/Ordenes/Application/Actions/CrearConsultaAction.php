<?php

declare(strict_types=1);

namespace App\Modules\Ordenes\Application\Actions;

use App\Modules\Casos\Contracts\CasoLookup;
use App\Modules\Ordenes\Application\Services\Encaminamiento;
use App\Modules\Ordenes\Domain\Enums\EstadoConsulta;
use App\Modules\Ordenes\Domain\Models\ConsultaBuscador;
use App\Modules\Ordenes\Domain\Models\MensajeConsulta;
use App\Modules\Stock\Contracts\PiezasParaDesarmar;
use App\Modules\Tramites\Contracts\CatalogoPiezas;
use App\Shared\Auth\Actor;
use App\Shared\Exceptions\ReglaDeNegocioException;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * La consulta al buscador (§6.5, C.5): el vendedor pregunta por una pieza de un vehículo y la consulta le llega al
 * buscador de la ubicación donde está ese vehículo. Reenviar la misma (mismo uuid) devuelve la que ya estaba.
 */
final readonly class CrearConsultaAction
{
    public function __construct(
        private CasoLookup $casos,
        private CatalogoPiezas $catalogo,
        private PiezasParaDesarmar $piezas,
        private Encaminamiento $encaminamiento,
    ) {}

    public function execute(string $uuid, string $casoUuid, string $piezaCatalogoUuid, ?string $piezaUuid, string $texto, Actor $actor): ConsultaBuscador
    {
        $existente = ConsultaBuscador::query()->where('uuid', $uuid)->first();
        if ($existente !== null) {
            return $existente->vendedor_id === $actor->userId()
                ? $existente
                : throw new ReglaDeNegocioException('consulta_repetida', 'Esa consulta ya se cargó. Volvé a abrir la pantalla.');
        }

        $caso = $this->casos->porUuid($casoUuid) ?? throw new ReglaDeNegocioException('caso_inexistente', 'No encontramos ese vehículo.');
        $catalogo = $this->catalogo->porUuids([$piezaCatalogoUuid])[$piezaCatalogoUuid] ?? throw new ReglaDeNegocioException('pieza_inexistente', 'Esa pieza no está en el catálogo.');
        $piezaId = null;
        $estructuraId = null;
        if ($piezaUuid !== null) {
            $pieza = $this->piezas->porUuid($piezaUuid);
            if ($pieza === null || $pieza->casoId !== $caso->id) {
                throw new ReglaDeNegocioException('pieza_de_otro_vehiculo', 'Esa pieza no es de ese vehículo.');
            }
            $piezaId = $pieza->id;
            $estructuraId = $pieza->estructuraId;
        }
        // Al buscador de donde está la pieza: del vehículo partido, la parte donde sigue puesta (§6.4, D-281).
        $donde = $this->encaminamiento->dondeEsta($caso->id, $estructuraId);

        return DB::transaction(function () use ($uuid, $caso, $catalogo, $piezaId, $donde, $texto, $actor): ConsultaBuscador {
            $consulta = ConsultaBuscador::query()->create([
                'uuid' => $uuid,
                'caso_id' => $caso->id,
                'pieza_catalogo_id' => $catalogo->id,
                'pieza_id' => $piezaId,
                'vendedor_id' => $actor->userId(),
                'ubicacion_id' => $donde->ubicacionId,
                'estado' => EstadoConsulta::Abierta,
            ]);
            MensajeConsulta::query()->create([
                'consulta_id' => $consulta->id,
                'autor_id' => $actor->userId(),
                'de_buscador' => false,
                'texto' => trim($texto),
                'created_at' => CarbonImmutable::now(),
            ]);

            return $consulta;
        });
    }
}
