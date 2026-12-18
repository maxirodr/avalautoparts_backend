<?php

declare(strict_types=1);

namespace App\Modules\Importacion\Domain\Planilla;

use Closure;

/**
 * Una hoja abierta: encabezados y un recorrido de filas que se puede repetir (cada recorrido
 * vuelve a leer el archivo por streaming, sin cargarlo entero en memoria).
 */
final readonly class PlanillaLeida
{
    /**
     * @param  list<string>  $hojas
     * @param  list<string>  $encabezados
     * @param  Closure(): iterable<FilaPlanilla>  $recorrido
     */
    public function __construct(
        public FormatoPlanilla $formato,
        public array $hojas,
        public ?string $hoja,
        public array $encabezados,
        private Closure $recorrido,
    ) {}

    /** @return iterable<FilaPlanilla> */
    public function filas(): iterable
    {
        return ($this->recorrido)();
    }
}
