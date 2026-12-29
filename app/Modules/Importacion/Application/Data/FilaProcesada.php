<?php

declare(strict_types=1);

namespace App\Modules\Importacion\Application\Data;

use App\Modules\Importacion\Domain\Esquemas\Motivo;

final readonly class FilaProcesada
{
    /**
     * @param  array<string, string>  $crudos
     * @param  array<string, scalar|list<string>|null>  $normalizados
     * @param  list<Motivo>  $motivos
     */
    public function __construct(
        public int $numero,
        public array $crudos,
        public array $normalizados,
        public array $motivos,
        public bool $omitida = false,
    ) {}

    public function esValida(): bool
    {
        return $this->motivos === [] && ! $this->omitida;
    }
}
