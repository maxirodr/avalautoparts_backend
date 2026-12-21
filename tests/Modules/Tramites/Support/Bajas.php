<?php

declare(strict_types=1);

namespace Tests\Modules\Tramites\Support;

use App\Modules\Casos\Contracts\PiezaPedidaData;
use App\Modules\Casos\Domain\Models\Caso;
use App\Modules\Tramites\Application\Actions\FinishTramiteAction;
use App\Modules\Tramites\Application\Actions\OpenTramiteAction;
use App\Modules\Tramites\Application\Actions\RegisterDocumentacionEnBahiaAction;
use App\Modules\Tramites\Application\Actions\SendTramiteAction;
use App\Modules\Tramites\Domain\Models\PiezaCatalogo;
use App\Modules\Tramites\Domain\Models\Tramite;

/** Trámites de baja para los tests, en el paso que haga falta. Datos ficticios. */
final class Bajas
{
    /** @param  list<PiezaCatalogo>  $piezas */
    public static function armando(int $casoId = 1, string $tipoCaso = 'baja_04d', array $piezas = [], string $tipoVehiculo = 'auto'): Tramite
    {
        $caso = Caso::query()->find($casoId) ?? casoConId($casoId, dominio: 'ZZ999ZZ', tipoCaso: $tipoCaso);
        $caso->vehiculo()->update(['tipo_vehiculo' => $tipoVehiculo]);

        $tramite = app(OpenTramiteAction::class)->execute(
            $casoId,
            $tipoCaso,
            array_map(static fn (PiezaCatalogo $p): PiezaPedidaData => new PiezaPedidaData($p->uuid, true), $piezas),
            null,
        );
        expect($tramite)->toBeInstanceOf(Tramite::class);

        return $tramite;
    }

    /** @param  list<PiezaCatalogo>  $piezas */
    public static function enviada(int $casoId = 1, string $tipoCaso = 'baja_04d', array $piezas = []): Tramite
    {
        $tramite = self::armando($casoId, $tipoCaso, $piezas);
        app(RegisterDocumentacionEnBahiaAction::class)->execute($tramite->uuid, actorDePrueba());

        return app(SendTramiteAction::class)->execute($tramite->uuid, true, actorDePrueba());
    }

    /** @param  list<PiezaCatalogo>  $piezas */
    public static function finalizada(int $casoId = 1, string $tipoCaso = 'baja_04d', array $piezas = []): Tramite
    {
        return app(FinishTramiteAction::class)->execute(self::enviada($casoId, $tipoCaso, $piezas)->uuid, null, actorDePrueba());
    }
}
