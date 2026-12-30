<?php

declare(strict_types=1);

namespace App\Modules\Stock\Application\Actions;

use App\Modules\Stock\Application\Services\HistorialDePieza;
use App\Modules\Stock\Domain\Enums\EstadoComercialPieza;
use App\Modules\Stock\Domain\Enums\MaquinaPieza;
use App\Modules\Stock\Domain\Models\Pieza;
use App\Modules\Stock\Domain\Models\PiezaHistorial;
use App\Modules\Stock\Events\EstadoComercialDePiezaCambiado;
use App\Shared\Exceptions\ReglaDeNegocioException;
use Illuminate\Support\Facades\DB;

/**
 * Entre la primera y la tercera entrega se sigue vendiendo por el sistema anterior (§10): lo que se vendió allá se
 * descuenta del stock nuevo, y si allá se deshace la venta, la pieza vuelve. Cada cosa queda en la historia de la
 * pieza marcada como del sistema anterior: así se distingue de una venta hecha acá, que esto nunca deshace.
 */
final readonly class VentaDelSistemaAnteriorAction
{
    public const string REFERENCIA = 'sistema_anterior';

    public function __construct(private HistorialDePieza $historial) {}

    /** La misma venta del sistema anterior dos veces no cambia nada; cualquier otro estado que no sea disponible, sí traba. */
    public function descontar(int $piezaId, ?int $actorId): void
    {
        DB::transaction(function () use ($piezaId, $actorId): void {
            $pieza = $this->pieza($piezaId);

            if ($pieza->estado_comercial === EstadoComercialPieza::Vendida && $this->vendidaPorElSistemaAnterior($pieza)) {
                return;
            }

            if ($pieza->estado_comercial !== EstadoComercialPieza::Disponible) {
                throw new ReglaDeNegocioException('pieza_no_disponible', match ($pieza->estado_comercial) {
                    EstadoComercialPieza::Vendida => 'Esa pieza ya está vendida.',
                    EstadoComercialPieza::Reservada => 'Esa pieza está reservada para un cliente.',
                    default => 'Esa pieza está comprometida en una orden.',
                });
            }

            $this->cambiar($pieza, EstadoComercialPieza::Vendida, 'Vendida por el sistema anterior', $actorId);
        });
    }

    /** Solo deshace la venta del sistema anterior: si la pieza no está vendida, no hay nada que hacer. */
    public function devolver(int $piezaId, ?int $actorId): void
    {
        DB::transaction(function () use ($piezaId, $actorId): void {
            $pieza = $this->pieza($piezaId);

            if ($pieza->estado_comercial !== EstadoComercialPieza::Vendida) {
                return;
            }

            if (! $this->vendidaPorElSistemaAnterior($pieza)) {
                throw new ReglaDeNegocioException('venta_de_este_sistema', 'Esa pieza se vendió en este sistema: esa venta no se deshace desde el sistema anterior.');
            }

            $this->cambiar($pieza, EstadoComercialPieza::Disponible, 'Venta deshecha en el sistema anterior', $actorId);
        });
    }

    private function pieza(int $piezaId): Pieza
    {
        return Pieza::query()->whereKey($piezaId)->lockForUpdate()->first()
            ?? throw new ReglaDeNegocioException('pieza_inexistente', 'Esa pieza no está en el stock.');
    }

    /** Lo último que le pasó comercialmente a la pieza fue la venta del sistema anterior. */
    private function vendidaPorElSistemaAnterior(Pieza $pieza): bool
    {
        $ultimo = PiezaHistorial::query()->where('pieza_id', $pieza->id)->where('maquina', MaquinaPieza::EstadoComercial)
            ->orderByDesc('id')->first();

        return $ultimo !== null && $ultimo->hacia === EstadoComercialPieza::Vendida->value && $ultimo->referencia_tipo === self::REFERENCIA;
    }

    private function cambiar(Pieza $pieza, EstadoComercialPieza $hacia, string $motivo, ?int $actorId): void
    {
        $desde = $pieza->estado_comercial;
        $pieza->forceFill(['estado_comercial' => $hacia, 'updated_by' => $actorId])->save();
        $this->historial->anotar($pieza, MaquinaPieza::EstadoComercial, $desde->value, $hacia->value, $actorId, $motivo, self::REFERENCIA);

        event(new EstadoComercialDePiezaCambiado($pieza->id, $pieza->caso_id, $desde->value, $hacia->value));
    }
}
