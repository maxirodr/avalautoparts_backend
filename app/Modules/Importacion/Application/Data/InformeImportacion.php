<?php

declare(strict_types=1);

namespace App\Modules\Importacion\Application\Data;

/**
 * El informe de una corrida: leídas, válidas, cargadas y rechazadas por motivo.
 * Solo conteos y números de fila: 🔴 nunca el contenido de las celdas.
 */
final readonly class InformeImportacion
{
    /**
     * @param  array<string, int>  $rechazosPorMotivo  código de motivo → filas
     * @param  array<string, list<int>>  $filasPorMotivo  código de motivo → primeros números de fila
     */
    public function __construct(
        public string $tipo,
        public ?string $importacionUuid,
        public ?string $estado,
        public int $leidas,
        public int $validas,
        public int $rechazadas,
        public int $aplicadas,
        public array $rechazosPorMotivo,
        public array $filasPorMotivo,
        /** Fuera del período pedido: no se traen (E1-IMP-03 crit. 2). */
        public int $omitidas = 0,
        /** Cargadas, pero con algo para revisar. */
        public int $conAviso = 0,
    ) {}

    public function porcentajeRechazado(): float
    {
        return $this->leidas === 0 ? 0.0 : round($this->rechazadas * 100 / $this->leidas, 2);
    }

    public function porcentajeMotivo(string $codigo): float
    {
        return $this->leidas === 0 ? 0.0 : round(($this->rechazosPorMotivo[$codigo] ?? 0) * 100 / $this->leidas, 2);
    }
}
