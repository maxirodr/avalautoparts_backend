<?php

declare(strict_types=1);

namespace App\Modules\Ordenes\Application\Actions;

use App\Modules\Ordenes\Domain\Models\ConsultaBuscador;
use App\Modules\Stock\Contracts\ConfirmacionDePiezas;
use App\Modules\Stock\Contracts\PiezasParaDesarmar;
use App\Shared\Auth\Actor;
use App\Shared\Exceptions\ReglaDeNegocioException;

/**
 * «Cada vez que se consulta una pieza, el buscador la confirma al ir a verla (solo esa pieza, sin frenar su trabajo)»
 * (§10, E2-ORD-13): desde la consulta, la pieza sugerida pasa a confirmada en el stock. Repetirlo no hace nada.
 */
final readonly class ConfirmarPiezaDeLaConsultaAction
{
    public function __construct(
        private PiezasParaDesarmar $piezas,
        private ConfirmacionDePiezas $confirmacion,
    ) {}

    /** @return bool true si la confirmó ahora; false si ya estaba confirmada */
    public function execute(ConsultaBuscador $consulta, Actor $actor): bool
    {
        if ($consulta->vendedor_id === $actor->userId()) {
            throw new ReglaDeNegocioException('confirma_quien_la_ve', 'La pieza la confirma quien va a verla al vehículo.');
        }

        $pieza = $consulta->pieza_id === null ? null : ($this->piezas->porIds([$consulta->pieza_id])[$consulta->pieza_id] ?? null);
        if ($pieza === null) {
            throw new ReglaDeNegocioException('consulta_sin_pieza', 'Esa consulta es por una pieza que no está cargada en el stock: no hay nada que confirmar.');
        }

        return $this->confirmacion->confirmarAlVerla($pieza->uuid, $actor->userId());
    }
}
