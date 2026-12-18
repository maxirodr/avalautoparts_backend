<?php

declare(strict_types=1);

namespace App\Modules\Importacion\Domain\Ports;

use App\Modules\Importacion\Domain\Esquemas\Motivo;

/** Puerto: el informe de errores descargable (una fila por renglón rechazado, con su motivo y sus celdas). */
interface EscritorInformeRechazos
{
    /**
     * @param  list<string>  $encabezados  los de la planilla original
     * @param  iterable<array{numero: int, motivos: list<Motivo>, celdas: array<string, string>}>  $rechazos
     */
    public function escribir(string $ruta, array $encabezados, iterable $rechazos): int;
}
