<?php

declare(strict_types=1);

namespace App\Modules\Tramites\Application\Services;

use App\Modules\Tramites\Domain\Enums\ObleaEstado;
use App\Modules\Tramites\Domain\Enums\OrigenOblea;
use App\Modules\Tramites\Domain\Enums\TipoOblea;
use App\Modules\Tramites\Domain\Models\Oblea;
use App\Modules\Tramites\Domain\Models\ObleaHistorial;
use App\Modules\Tramites\Events\ObleaAsignada;
use App\Shared\Exceptions\ReglaDeNegocioException;
use App\Shared\Obleas\NumeroOblea;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Database\UniqueConstraintViolationException;

/**
 * Lo único que da de alta y mueve una oblea, siempre dentro de la transacción de quien llama. Asignarla a una pieza
 * es para siempre: no hay forma de sacársela ni de pasarla a otra (§6.3).
 */
final readonly class MovimientosDeObleas
{
    public function __construct(private Dispatcher $eventos) {}

    /** Buscada por identidad: con 8 dígitos, con 10 o sin ceros es la misma. */
    public function buscar(NumeroOblea $numero): ?Oblea
    {
        return Oblea::query()->where('numero_sin_ceros', $numero->identidad())->lockForUpdate()->first();
    }

    public function alta(
        NumeroOblea $numero,
        TipoOblea $tipo,
        OrigenOblea $origen,
        ObleaEstado $estado,
        ?int $actorId,
        ?int $tramiteId = null,
        ?int $compraId = null,
    ): Oblea {
        if ($this->buscar($numero) !== null) {
            throw new ReglaDeNegocioException('oblea_ya_existe', "La oblea {$numero->valor()} ya está cargada en el sistema.");
        }

        try {
            $oblea = Oblea::query()->create([
                'numero' => $numero->valor(),
                'numero_leido' => mb_substr($numero->leido(), 0, 40),
                'codigo_escaneado' => $numero->codigoEscaneado() === null ? null : mb_substr($numero->codigoEscaneado(), 0, 512),
                'formato' => $numero->formato()->clave(),
                'tipo' => $tipo,
                'origen' => $origen,
                'estado' => $estado,
                'tramite_id' => $tramiteId,
                'compra_obleas_id' => $compraId,
                'created_by' => $actorId,
                'updated_by' => $actorId,
            ]);
        } catch (UniqueConstraintViolationException) {
            throw new ReglaDeNegocioException('oblea_ya_existe', "La oblea {$numero->valor()} la acaba de cargar otra persona.");
        }
        $this->anotar($oblea, null, $actorId);

        return $oblea;
    }

    /** Repetir la misma asignación no hace nada; pedirla para otra pieza se rechaza. */
    public function asignar(Oblea $oblea, int $piezaId, int $tramiteId, ?int $casoId, ?int $actorId): void
    {
        if ($oblea->pieza_id === $piezaId) {
            return;
        }

        if (! $oblea->estado->puedePasarA(ObleaEstado::Asignada)) {
            throw new ReglaDeNegocioException('oblea_no_disponible', $oblea->pieza_id === null
                ? "La oblea {$oblea->numero} no está disponible."
                : "La oblea {$oblea->numero} ya es de otra pieza, y eso no se cambia.");
        }

        if (Oblea::query()->where('pieza_vigente_id', $piezaId)->exists()) {
            throw new ReglaDeNegocioException('pieza_ya_tiene_oblea', 'La pieza ya tiene su oblea, y eso no se cambia.');
        }

        $desde = $oblea->estado;
        // Si otra persona la asignó recién, gana la primera: la segunda no encuentra la fila libre.
        $tomada = Oblea::query()->whereKey($oblea->id)->whereNull('pieza_id')->where('estado', $desde)->update([
            'estado' => ObleaEstado::Asignada,
            'pieza_id' => $piezaId,
            'tramite_id' => $tramiteId,
            'asignada_at' => CarbonImmutable::now(),
            'asignada_por' => $actorId,
            'updated_by' => $actorId,
        ]);

        if ($tomada !== 1) {
            throw new ReglaDeNegocioException('oblea_no_disponible', "La oblea {$oblea->numero} la acaba de tomar otra persona.");
        }

        $oblea->refresh();
        $this->anotar($oblea, $desde, $actorId);
        $this->eventos->dispatch(new ObleaAsignada($piezaId, $casoId, $oblea->uuid, $actorId));
    }

    private function anotar(Oblea $oblea, ?ObleaEstado $desde, ?int $actorId, ?string $motivo = null, ?int $archivoId = null): void
    {
        ObleaHistorial::query()->create([
            'oblea_id' => $oblea->id,
            'estado_desde' => $desde,
            'estado_hacia' => $oblea->estado,
            'pieza_id' => $oblea->pieza_id,
            'motivo' => $motivo,
            'archivo_id' => $archivoId,
            'created_by' => $actorId,
        ]);
    }
}
