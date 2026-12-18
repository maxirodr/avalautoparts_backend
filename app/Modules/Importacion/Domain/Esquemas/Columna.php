<?php

declare(strict_types=1);

namespace App\Modules\Importacion\Domain\Esquemas;

use App\Modules\Importacion\Domain\Rules\Texto;

/** Una columna que el importador espera, con los encabezados que acepta (comparados sin tildes, mayúsculas ni espacios). */
final readonly class Columna
{
    /** @param  list<string>  $encabezados */
    public function __construct(
        public string $clave,
        public array $encabezados,
        public bool $requerida = false,
    ) {}

    public function acepta(string $encabezado): bool
    {
        $buscado = Texto::claveEncabezado($encabezado);

        foreach ([$this->clave, ...$this->encabezados] as $aceptado) {
            if (Texto::claveEncabezado($aceptado) === $buscado) {
                return true;
            }
        }

        return false;
    }
}
