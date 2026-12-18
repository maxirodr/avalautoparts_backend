<?php

declare(strict_types=1);

namespace App\Modules\Tramites\Domain\Planillas\Lectura;

use App\Modules\Tramites\Domain\Catalogo\CorrespondenciaCatalogo;
use App\Modules\Tramites\Domain\Catalogo\DescripcionPieza;
use App\Modules\Tramites\Domain\Planillas\RenglonPlanilla;
use App\Shared\Obleas\NumeroOblea;

/** Un renglón de la planilla con lo que se pudo resolver de él. */
final readonly class RenglonInforme
{
    /** @param list<MotivoRenglon> $motivos */
    public function __construct(
        public int $fila,
        public RenglonPlanilla $renglon,
        public ?NumeroOblea $numero,
        public DescripcionPieza $descripcion,
        public CorrespondenciaCatalogo $correspondencia,
        public array $motivos,
    ) {}

    public function estado(): EstadoRenglon
    {
        foreach ($this->motivos as $motivo) {
            if ($motivo->esError()) {
                return EstadoRenglon::ConError;
            }
        }

        return $this->motivos === [] ? EstadoRenglon::Listo : EstadoRenglon::ARevisar;
    }
}
