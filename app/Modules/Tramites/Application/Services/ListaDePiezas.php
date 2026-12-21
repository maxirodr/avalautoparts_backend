<?php

declare(strict_types=1);

namespace App\Modules\Tramites\Application\Services;

use App\Modules\Casos\Contracts\NumerosDeFabrica;
use App\Modules\Tramites\Domain\Models\PiezaCatalogo;
use App\Modules\Tramites\Domain\Models\Tramite;
use App\Modules\Tramites\Domain\Models\TramitePieza;

/**
 * La lista de piezas recuperables del trámite (§6.3). El número grabado de fábrica se toma solo de la ficha del
 * vehículo; lo que se tipeó a mano no se pisa.
 */
final readonly class ListaDePiezas
{
    public function __construct(private NumerosDeFabrica $numeros) {}

    public function agregar(Tramite $tramite, PiezaCatalogo $pieza, ?string $numeroGrabado, ?int $actorId): TramitePieza
    {
        return TramitePieza::query()->create([
            'tramite_id' => $tramite->id,
            'pieza_catalogo_id' => $pieza->id,
            'recuperable' => true,
            'exige_numero_grabado' => $pieza->tiene_numero_grabado,
            'numero_grabado' => $pieza->tiene_numero_grabado ? ($numeroGrabado ?? $this->deLaFicha($tramite->caso_id, $pieza)) : null,
            'requiere_ingeniero' => $pieza->requiere_ingeniero,
            'created_by' => $actorId,
            'updated_by' => $actorId,
        ]);
    }

    /** La ficha se pudo completar después de armar la lista: se vuelve a mirar antes de congelarla. */
    public function completarNumeros(Tramite $tramite): void
    {
        $tramite->load('piezas.piezaCatalogo');

        foreach ($tramite->piezas as $renglon) {
            $numero = $renglon->faltaNumeroGrabado() ? $this->deLaFicha($tramite->caso_id, $renglon->piezaCatalogo) : null;
            if ($numero !== null) {
                $renglon->forceFill(['numero_grabado' => $numero])->save();
            }
        }
    }

    private function deLaFicha(int $casoId, PiezaCatalogo $pieza): ?string
    {
        return $pieza->esDelChasis() ? $this->numeros->chasis($casoId) : $this->numeros->motor($casoId);
    }
}
