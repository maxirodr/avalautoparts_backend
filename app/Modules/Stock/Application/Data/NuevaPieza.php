<?php

declare(strict_types=1);

namespace App\Modules\Stock\Application\Data;

use App\Modules\Stock\Domain\Enums\ConfirmacionPieza;
use App\Modules\Stock\Domain\Enums\EstadoConservacion;
use App\Modules\Stock\Domain\Enums\OrigenPieza;
use App\Modules\Stock\Domain\Enums\SituacionPieza;

/** Una pieza que entra al stock: de la recepción, de la planilla, del alta manual o de la migración. */
final readonly class NuevaPieza
{
    public function __construct(
        public ?int $casoId,
        public ?int $rp,
        public int $piezaCatalogoId,
        public bool $conDocumentacion,
        public OrigenPieza $origen,
        public ConfirmacionPieza $confirmacion = ConfirmacionPieza::Sugerida,
        public SituacionPieza $situacion = SituacionPieza::Puesta,
        public ?int $estanteriaId = null,
        public ?int $ubicacionId = null,
        public ?EstadoConservacion $estadoConservacion = null,
        public ?string $observacion = null,
        public ?string $codigoInternoLegado = null,
        public ?string $codigoInternoAutoLegado = null,
        public ?int $documentoCasoId = null,
        public ?string $recepcionUuid = null,
        public ?string $uuid = null,
        public ?string $motivo = null,
        public ?string $numeroGrabado = null,
        /**
         * La pieza del stock del sistema actual que ya tiene su oblea (el ente la autorizó): true si el trámite de su
         * caso ya terminó, false si todavía no. null en el resto: lo dice la planilla del ente cuando llega.
         */
        public ?bool $tramiteFinalizado = null,
    ) {}
}
