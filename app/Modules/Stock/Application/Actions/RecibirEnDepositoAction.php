<?php

declare(strict_types=1);

namespace App\Modules\Stock\Application\Actions;

use App\Modules\Casos\Contracts\CasoBloqueos;
use App\Modules\Stock\Application\Services\HistorialDePieza;
use App\Modules\Stock\Domain\Enums\ConfirmacionPieza;
use App\Modules\Stock\Domain\Enums\EstadoComercialPieza;
use App\Modules\Stock\Domain\Enums\MaquinaPieza;
use App\Modules\Stock\Domain\Enums\SituacionPieza;
use App\Modules\Stock\Domain\Models\Pieza;
use App\Modules\Stock\Events\PiezaMovida;
use App\Shared\Exceptions\ReglaDeNegocioException;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * El depósito de autopartes recibe lo que bajó del predio (§6.4): las piezas sueltas de distintos vehículos, de a una,
 * o el lote de un vehículo que llega en el carrito del desarme de interior. Una pieza que todavía figuraba puesta y
 * llega al depósito ya salió del vehículo; la que figuraba a confirmar queda confirmada, porque alguien la vio
 * («el receptor y el depósito corroboran qué llegó», §6.2). Recibir otra vez lo ya recibido acá no hace nada.
 */
final readonly class RecibirEnDepositoAction
{
    public function __construct(
        private GuardarEstanteriaAction $depositos,
        private CasoBloqueos $bloqueos,
        private HistorialDePieza $historial,
    ) {}

    /**
     * @param  list<string>  $piezaUuids
     * @return int cuántas recibió
     */
    public function execute(int $depositoId, string $depositoNombre, array $piezaUuids, int $actorId): int
    {
        $this->depositos->verificarDeposito($depositoId);

        return DB::transaction(function () use ($depositoId, $depositoNombre, $piezaUuids, $actorId): int {
            $piezas = Pieza::query()->whereIn('uuid', $piezaUuids)->orderBy('id')->lockForUpdate()->get();
            if ($piezas->count() !== count(array_unique($piezaUuids))) {
                throw new ReglaDeNegocioException('pieza_inexistente', 'Una de las piezas ya no está en el stock. Volvé a abrir la lista.');
            }

            $recibidas = 0;
            foreach ($piezas as $pieza) {
                $recibidas += $this->recibir($pieza, $depositoId, $depositoNombre, $actorId) ? 1 : 0;
            }

            return $recibidas;
        }, attempts: 3);
    }

    private function recibir(Pieza $pieza, int $depositoId, string $depositoNombre, int $actorId): bool
    {
        if ($pieza->recibida_at !== null && $pieza->ubicacion_id === $depositoId && $pieza->situacion !== SituacionPieza::Puesta) {
            return false;
        }

        $this->controlar($pieza);
        $desde = $pieza->situacion;
        $ahora = CarbonImmutable::now();
        $pieza->forceFill([
            'situacion' => SituacionPieza::Desarmada,
            'ubicacion_id' => $depositoId,
            'estructura_id' => null,
            'recibida_at' => $ahora,
            'recibida_por' => $actorId,
            ...$pieza->confirmacion === ConfirmacionPieza::Sugerida
                ? ['confirmacion' => ConfirmacionPieza::Confirmada, 'confirmada_at' => $ahora, 'confirmada_por' => $actorId]
                : [],
            'updated_by' => $actorId,
        ])->save();

        $this->historial->anotar($pieza, MaquinaPieza::Situacion, $desde->value, SituacionPieza::Desarmada->value, $actorId,
            "Recibida en el depósito {$depositoNombre}");
        event(new PiezaMovida($pieza->id, $pieza->caso_id));

        return true;
    }

    private function controlar(Pieza $pieza): void
    {
        if ($pieza->confirmacion === ConfirmacionPieza::Descartada) {
            throw new ReglaDeNegocioException('pieza_descartada', 'Una de las piezas figura descartada: no está en el stock.');
        }
        if ($pieza->estado_comercial === EstadoComercialPieza::Vendida || ! in_array($pieza->situacion, [SituacionPieza::Puesta, SituacionPieza::Desarmada], true)) {
            throw new ReglaDeNegocioException('pieza_no_se_recibe', 'Una de las piezas ya está en un depósito, viajando o fuera del stock: no se recibe de nuevo.');
        }
        $casoId = $pieza->caso_id;
        if ($pieza->situacion === SituacionPieza::Puesta && $casoId !== null
            && (! $this->bloqueos->seDesarma($casoId) || $this->bloqueos->estaComplicado($casoId) || $this->bloqueos->estaAnulado($casoId))) {
            throw new ReglaDeNegocioException('vehiculo_no_se_desarma', 'El vehículo de una de las piezas no se desarma (Caso Complicado, anulado o 08).');
        }
    }
}
