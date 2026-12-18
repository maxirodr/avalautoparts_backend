<?php

declare(strict_types=1);

namespace App\Modules\Importacion\Infrastructure\Console;

use App\Modules\Importacion\Application\Data\InformeImportacion;
use App\Modules\Importacion\Domain\Enums\TipoImportacion;

/**
 * Salida común de los comandos: solo conteos, porcentajes y números de fila.
 * 🔴 Nunca el contenido de las celdas (puede haber datos personales).
 *
 * @mixin \Illuminate\Console\Command
 */
trait ImprimeInforme
{
    private function imprimirInforme(InformeImportacion $informe): void
    {
        $this->table(['Leídas', 'Válidas', 'Cargadas', 'Rechazadas', '% rechazado'], [[
            $informe->leidas, $informe->validas, $informe->aplicadas, $informe->rechazadas,
            number_format($informe->porcentajeRechazado(), 2, ',', '.').' %',
        ]]);

        if ($informe->rechazosPorMotivo === []) {
            $this->info('Sin filas rechazadas.');

            return;
        }

        $filas = [];

        foreach ($informe->rechazosPorMotivo as $codigo => $cantidad) {
            $filas[] = [
                $codigo,
                $cantidad,
                number_format($informe->porcentajeMotivo($codigo), 2, ',', '.').' %',
                implode(', ', $informe->filasPorMotivo[$codigo] ?? []),
            ];
        }

        $this->table(['Motivo', 'Filas', '% del total', 'Primeras filas'], $filas);
        $this->line('Una fila puede tener más de un motivo.');
    }

    private function tipo(string $valor): ?TipoImportacion
    {
        $tipo = TipoImportacion::tryFrom($valor);

        if ($tipo === null) {
            $this->error("Tipo desconocido: {$valor}. Tipos: ".implode(', ', array_map(static fn (TipoImportacion $t): string => $t->value, TipoImportacion::cases())));
        }

        return $tipo;
    }
}
