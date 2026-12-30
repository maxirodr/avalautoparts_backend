<?php

declare(strict_types=1);

namespace App\Modules\Importacion\Domain\Ports;

/**
 * Un destino que, además de cada fila, mira la corrida entera al cerrarla: el listado diario de ventas devuelve las
 * piezas de las ventas que ya no figuran («Recuperar Venta», E1-IMP-07 crit. 3).
 */
interface CierreDeCorrida
{
    public function alCerrar(ContextoDeCorrida $corrida): void;
}
