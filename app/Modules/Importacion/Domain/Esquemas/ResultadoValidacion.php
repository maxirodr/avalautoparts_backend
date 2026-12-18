<?php

declare(strict_types=1);

namespace App\Modules\Importacion\Domain\Esquemas;

final readonly class ResultadoValidacion
{
    /**
     * @param  array<string, scalar|list<string>|null>  $normalizados
     * @param  list<Motivo>  $motivos
     */
    public function __construct(
        public array $normalizados,
        public array $motivos,
    ) {}

    public function esValida(): bool
    {
        return $this->motivos === [];
    }
}
