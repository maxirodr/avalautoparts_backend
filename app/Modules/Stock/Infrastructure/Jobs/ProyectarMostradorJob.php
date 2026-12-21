<?php

declare(strict_types=1);

namespace App\Modules\Stock\Infrastructure\Jobs;

use App\Modules\Stock\Application\Actions\ProyectarPiezaEnMostrador;
use Illuminate\Contracts\Queue\ShouldBeUniqueUntilProcessing;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

/**
 * Rehace en el mostrador las piezas de un vehículo, o una suelta sin vehículo. Recibir un auto publica un evento
 * por pieza: mientras el primero espera en la cola, los demás no agregan trabajo.
 */
final class ProyectarMostradorJob implements ShouldBeUniqueUntilProcessing, ShouldQueue
{
    use Queueable;

    public int $tries = 5;

    public int $uniqueFor = 300;

    private function __construct(
        private readonly ?int $casoId,
        private readonly ?int $piezaId,
    ) {
        $this->onQueue('proyecciones');
        $this->afterCommit();
    }

    public static function delVehiculo(int $casoId): self
    {
        return new self($casoId, null);
    }

    public static function deLaPieza(int $piezaId): self
    {
        return new self(null, $piezaId);
    }

    /** @return list<int> */
    public function backoff(): array
    {
        return [1, 5, 30, 120];
    }

    public function uniqueId(): string
    {
        return $this->casoId === null ? "pieza:{$this->piezaId}" : "caso:{$this->casoId}";
    }

    public function handle(ProyectarPiezaEnMostrador $proyectar): void
    {
        if ($this->casoId !== null) {
            $proyectar->vehiculo($this->casoId);
        } elseif ($this->piezaId !== null) {
            $proyectar->pieza($this->piezaId);
        }
    }
}
