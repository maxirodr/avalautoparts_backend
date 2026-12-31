<?php

declare(strict_types=1);

namespace App\Modules\Stock\Infrastructure\Contracts;

use App\Modules\Stock\Application\Data\UnidadACompactar;
use App\Modules\Stock\Contracts\ParteDelVehiculo;
use App\Modules\Stock\Contracts\SituacionDelVehiculo;
use App\Modules\Stock\Contracts\SituacionDeVehiculos;
use App\Modules\Stock\Domain\Enums\EstadoCompactacion;
use App\Modules\Stock\Domain\Enums\EstadoEstructura;
use App\Modules\Stock\Domain\Models\Compactacion;
use App\Modules\Stock\Domain\Models\EstructuraVehiculo;

final class SituacionDeVehiculosPorEloquent implements SituacionDeVehiculos
{
    public function de(array $casoIds): array
    {
        if ($casoIds === []) {
            return [];
        }

        $partes = EstructuraVehiculo::query()->whereIn('caso_id', $casoIds)->orderBy('id')->get()->groupBy('caso_id');
        $compactaciones = Compactacion::query()->whereIn('caso_id', $casoIds)->whereIn('estado', EstadoCompactacion::vigentes())->get()
            ->mapWithKeys(static fn (Compactacion $c): array => [UnidadACompactar::claveDe($c->caso_id, $c->estructura_id) => $c->estado->value]);

        $situaciones = [];
        foreach ($casoIds as $casoId) {
            $situaciones[$casoId] = new SituacionDelVehiculo(
                casoId: $casoId,
                partes: array_values(($partes->get($casoId) ?? collect())->map(static fn (EstructuraVehiculo $parte): ParteDelVehiculo => new ParteDelVehiculo(
                    id: $parte->id,
                    uuid: $parte->uuid,
                    tipo: $parte->tipo->value,
                    guardada: $parte->estado === EstadoEstructura::Guardada,
                    compactacion: $compactaciones->get(UnidadACompactar::claveDe($casoId, $parte->id)),
                ))->all()),
                compactacion: $compactaciones->get(UnidadACompactar::claveDe($casoId, null)),
            );
        }

        return $situaciones;
    }
}
