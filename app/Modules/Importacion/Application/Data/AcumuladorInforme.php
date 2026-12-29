<?php

declare(strict_types=1);

namespace App\Modules\Importacion\Application\Data;

use App\Modules\Importacion\Domain\Esquemas\Motivo;

/** Va sumando filas al informe sin guardarlas. */
final class AcumuladorInforme
{
    private const int FILAS_POR_MOTIVO = 20;

    private int $leidas = 0;

    private int $validas = 0;

    private int $aplicadas = 0;

    /** @var array<string, int> */
    private array $rechazosPorMotivo = [];

    /** @var array<string, list<int>> */
    private array $filasPorMotivo = [];

    private int $rechazadas = 0;

    private int $omitidas = 0;

    private int $conAviso = 0;

    public function omitir(): void
    {
        $this->leidas++;
        $this->omitidas++;
    }

    public function avisar(): void
    {
        $this->conAviso++;
    }

    /** @param  list<Motivo>  $motivos */
    public function sumar(int $numeroFila, array $motivos, bool $aplicada = false): void
    {
        $this->leidas++;

        if ($motivos === []) {
            $this->validas++;
            $this->aplicadas += $aplicada ? 1 : 0;

            return;
        }

        $this->rechazadas++;

        foreach (array_unique(array_map(static fn (Motivo $m): string => $m->codigo, $motivos)) as $codigo) {
            $this->rechazosPorMotivo[$codigo] = ($this->rechazosPorMotivo[$codigo] ?? 0) + 1;

            if (count($this->filasPorMotivo[$codigo] ?? []) < self::FILAS_POR_MOTIVO) {
                $this->filasPorMotivo[$codigo][] = $numeroFila;
            }
        }
    }

    public function informe(string $tipo, ?string $uuid = null, ?string $estado = null): InformeImportacion
    {
        arsort($this->rechazosPorMotivo);

        return new InformeImportacion(
            $tipo, $uuid, $estado, $this->leidas, $this->validas, $this->rechazadas, $this->aplicadas,
            $this->rechazosPorMotivo, $this->filasPorMotivo, $this->omitidas, $this->conAviso,
        );
    }
}
