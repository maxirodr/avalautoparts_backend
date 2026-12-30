<?php

declare(strict_types=1);

namespace App\Modules\Stock\Infrastructure\Ordenes;

use App\Modules\Ordenes\Contracts\PiezaParaDesarmar;
use App\Modules\Ordenes\Contracts\PiezasParaDesarmar;
use App\Modules\Stock\Domain\Enums\ConfirmacionPieza;
use App\Modules\Stock\Domain\Enums\HabilitacionPieza;
use App\Modules\Stock\Domain\Enums\SituacionPieza;
use App\Modules\Stock\Domain\Models\Pieza;

/** Lo que Ordenes lee del stock para pedir y encaminar un desarme (§6.5). Solo lectura. */
final class PiezasParaDesarmarPorEloquent implements PiezasParaDesarmar
{
    public function porUuid(string $uuid): ?PiezaParaDesarmar
    {
        $pieza = Pieza::query()->where('uuid', $uuid)->first();

        return $pieza === null ? null : $this->dato($pieza);
    }

    public function porIds(array $piezaIds): array
    {
        if ($piezaIds === []) {
            return [];
        }

        return Pieza::query()->whereIn('id', $piezaIds)->get()
            ->mapWithKeys(fn (Pieza $pieza): array => [$pieza->id => $this->dato($pieza)])->all();
    }

    public function puestasDelVehiculo(int $casoId): array
    {
        return array_values(Pieza::query()
            ->where('caso_id', $casoId)
            ->where('situacion', SituacionPieza::Puesta->value)
            ->where('confirmacion', '<>', ConfirmacionPieza::Descartada->value)
            ->orderBy('pieza_catalogo_id')->orderBy('id')
            ->get()->map(fn (Pieza $pieza): PiezaParaDesarmar => $this->dato($pieza))->all());
    }

    private function dato(Pieza $pieza): PiezaParaDesarmar
    {
        return new PiezaParaDesarmar(
            id: $pieza->id,
            uuid: $pieza->uuid,
            casoId: $pieza->caso_id,
            rp: $pieza->rp,
            piezaCatalogoId: $pieza->pieza_catalogo_id,
            situacion: $pieza->situacion->value,
            confirmacion: $pieza->confirmacion->value,
            estadoComercial: $pieza->estado_comercial->value,
            conDocumentacion: $pieza->con_documentacion,
            habilitada: ! $pieza->con_documentacion || $pieza->habilitacion === HabilitacionPieza::Habilitada,
        );
    }
}
