<?php

declare(strict_types=1);

namespace App\Modules\Tramites\Application\Services;

use App\Modules\Tramites\Domain\Enums\ObleaEstado;
use App\Modules\Tramites\Domain\Enums\OrigenOblea;
use App\Modules\Tramites\Domain\Enums\TipoOblea;
use App\Modules\Tramites\Domain\Models\Oblea;
use App\Modules\Tramites\Domain\Models\ObleaHistorial;
use App\Modules\Tramites\Events\ObleaAsignada;
use App\Modules\Tramites\Events\ObleaPerdida;
use App\Shared\Exceptions\ReglaDeNegocioException;
use App\Shared\Obleas\NumeroOblea;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Str;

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

    /**
     * La oblea que la pieza ya tenía en el sistema anterior: entra asignada, sin compra ni trámite (no se sabe de
     * cuál salió). Quien llama controla antes que no sea de otra pieza ni que la pieza tenga otra.
     */
    public function migrada(NumeroOblea $numero, string $leido, TipoOblea $tipo, int $piezaId, ?int $actorId, string $motivo): Oblea
    {
        try {
            $oblea = Oblea::query()->create([
                'numero' => $numero->valor(),
                'numero_leido' => mb_substr($leido, 0, 40),
                'formato' => $numero->formato()->clave(),
                'tipo' => $tipo,
                'origen' => OrigenOblea::Migracion,
                'estado' => ObleaEstado::Asignada,
                'pieza_id' => $piezaId,
                'asignada_at' => CarbonImmutable::now(),
                'asignada_por' => $actorId,
                'created_by' => $actorId,
                'updated_by' => $actorId,
            ]);
        } catch (UniqueConstraintViolationException) {
            throw new ReglaDeNegocioException('oblea_ya_existe', 'Esa oblea, o la de esa pieza, la acaba de cargar otra persona. Volvé a intentarlo.');
        }

        $this->anotar($oblea, null, $actorId, $motivo);
        $this->eventos->dispatch(new ObleaAsignada($piezaId, null, $oblea->uuid, $actorId));

        return $oblea;
    }

    /**
     * Ninguna puede estar ya en el sistema, escrita con más o con menos ceros.
     *
     * @param  list<NumeroOblea>  $numeros
     */
    public function controlarQueSeanNuevas(array $numeros): void
    {
        $repetidas = [];
        foreach (array_chunk($numeros, 1000) as $tanda) {
            $repetidas = [...$repetidas, ...Oblea::query()
                ->whereIn('numero_sin_ceros', array_map(static fn (NumeroOblea $n): string => $n->identidad(), $tanda))->pluck('numero')->all()];
        }

        if ($repetidas !== []) {
            $algunas = implode(', ', array_slice($repetidas, 0, 5));
            $mas = count($repetidas) > 5 ? ' y '.(count($repetidas) - 5).' más' : '';
            throw new ReglaDeNegocioException('oblea_ya_existe', "Ya están cargadas: {$algunas}{$mas}.");
        }
    }

    /**
     * El alta de una compra que llegó: pueden ser miles, así que entran de a tandas.
     *
     * @param  list<NumeroOblea>  $numeros
     */
    public function entraronAlStock(array $numeros, TipoOblea $tipo, int $compraId, int $actorId): void
    {
        $ahora = CarbonImmutable::now();

        foreach (array_chunk($numeros, 500) as $tanda) {
            try {
                Oblea::query()->insert(array_map(static fn (NumeroOblea $n): array => [
                    'uuid' => Str::uuid7()->toString(),
                    'numero' => $n->valor(),
                    'numero_leido' => mb_substr($n->leido(), 0, 40),
                    'formato' => $n->formato()->clave(),
                    'tipo' => $tipo->value,
                    'origen' => OrigenOblea::StockPropio->value,
                    'estado' => ObleaEstado::Disponible->value,
                    'compra_obleas_id' => $compraId,
                    'created_at' => $ahora,
                    'updated_at' => $ahora,
                    'created_by' => $actorId,
                    'updated_by' => $actorId,
                ], $tanda));
            } catch (UniqueConstraintViolationException) {
                throw new ReglaDeNegocioException('oblea_ya_existe', 'Alguna de esas obleas la acaba de cargar otra persona.');
            }

            $ids = Oblea::query()->whereIn('numero_sin_ceros', array_map(static fn (NumeroOblea $n): string => $n->identidad(), $tanda))->pluck('id')->all();
            ObleaHistorial::query()->insert(array_map(static fn (mixed $id): array => [
                'uuid' => Str::uuid7()->toString(),
                'oblea_id' => $id,
                'estado_hacia' => ObleaEstado::Disponible->value,
                'created_at' => $ahora,
                'created_by' => $actorId,
            ], $ids));
        }
    }

    /** Se perdió o se dañó antes de usarla: sale del stock. */
    public function darDeBaja(Oblea $oblea, string $motivo, int $actorId): void
    {
        $this->pasar($oblea, ObleaEstado::DadaDeBaja, ['baja_motivo' => $motivo], $actorId, $motivo);
    }

    public function denunciar(Oblea $oblea, int $archivoId, int $actorId): void
    {
        $this->pasar($oblea, ObleaEstado::Denunciada, ['denuncia_archivo_id' => $archivoId], $actorId, null, $archivoId);
    }

    /** Se perdió ya asignada: sigue siendo de su pieza, que queda solo para venta directa. */
    public function marcarPerdida(Oblea $oblea, string $motivo, int $actorId): void
    {
        if ($oblea->perdida_at !== null) {
            return;
        }

        $piezaId = $oblea->pieza_id;
        if ($oblea->estado !== ObleaEstado::Asignada || $piezaId === null) {
            throw new ReglaDeNegocioException('oblea_no_disponible', "La oblea {$oblea->numero} no es la vigente de ninguna pieza.");
        }

        $oblea->update(['perdida_at' => CarbonImmutable::now(), 'baja_motivo' => $motivo, 'updated_by' => $actorId]);
        $this->anotar($oblea, $oblea->estado, $actorId, $motivo);
        $this->eventos->dispatch(new ObleaPerdida($piezaId, $oblea->uuid, $actorId));
    }

    /** @param  array<string, mixed>  $datos */
    private function pasar(Oblea $oblea, ObleaEstado $hacia, array $datos, int $actorId, ?string $motivo, ?int $archivoId = null): void
    {
        $desde = $oblea->estado;
        if (! $desde->puedePasarA($hacia)) {
            throw new ReglaDeNegocioException('oblea_no_disponible', $hacia === ObleaEstado::Denunciada
                ? 'La denuncia se adjunta a una oblea dada de baja del stock.'
                : "La oblea {$oblea->numero} no está disponible.");
        }

        $oblea->update([...$datos, 'estado' => $hacia, 'updated_by' => $actorId]);
        $this->anotar($oblea, $desde, $actorId, $motivo, $archivoId);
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
