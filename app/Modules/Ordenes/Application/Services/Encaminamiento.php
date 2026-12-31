<?php

declare(strict_types=1);

namespace App\Modules\Ordenes\Application\Services;

use App\Modules\Ordenes\Contracts\OrdenesParametro;
use App\Modules\Ordenes\Domain\Enums\AreaDesarme;
use App\Modules\Predio\Contracts\UbicacionActual;
use App\Modules\Predio\Contracts\Ubicaciones;
use App\Modules\Stock\Contracts\PiezaParaDesarmar;
use App\Modules\Tramites\Contracts\CatalogoPiezas;
use App\Shared\Exceptions\ReglaDeNegocioException;
use App\Shared\Parametros\Parametros;

/**
 * A quién le llega cada orden (§6.5, §8): a la ubicación donde está el vehículo y al área que saca esa pieza
 * (interior: motores y cajas, configurable; el resto, exterior). Nunca a otro predio. Si ahí no se hace ese
 * desarme, la orden queda esperando el auto. Del vehículo partido cuenta el lugar de la parte donde está la pieza.
 */
final readonly class Encaminamiento
{
    public function __construct(
        private LugarDeLasPartes $lugaresDeLasPartes,
        private Ubicaciones $lugares,
        private CatalogoPiezas $catalogo,
        private Parametros $parametros,
    ) {}

    public function area(int $piezaCatalogoId): AreaDesarme
    {
        $codigo = $this->catalogo->porId($piezaCatalogoId)?->codigoOficial;
        $deInterior = array_map('strval', $this->parametros->lista(OrdenesParametro::PiezasDeInterior));

        return $codigo !== null && in_array($codigo, $deInterior, true) ? AreaDesarme::Interior : AreaDesarme::Exterior;
    }

    /** Dónde está hoy el vehículo. Viajando no tiene a quién llegarle todavía. */
    public function dondeEsta(int $casoId, ?int $estructuraId = null): UbicacionActual
    {
        $actual = $this->lugaresDeLasPartes->de($casoId, $estructuraId);

        if ($actual === null || $actual->ubicacionId === null) {
            throw new ReglaDeNegocioException('vehiculo_sin_ubicacion', 'El vehículo todavía no está en ningún lugar (viaja o no se recibió): pedilo cuando llegue.');
        }

        return $actual;
    }

    /** Dónde está la pieza que se pide: el vehículo o, si está partido, la parte donde sigue puesta (§6.4, D-281). */
    public function dondeEstaLaPieza(PiezaParaDesarmar $pieza): UbicacionActual
    {
        return $this->dondeEsta((int) $pieza->casoId, $pieza->estructuraId);
    }

    /** La ubicación de esa parte hoy; null si viaja o no se recibió. */
    public function ubicacionDe(int $casoId, ?int $estructuraId): ?int
    {
        return $this->lugaresDeLasPartes->de($casoId, $estructuraId)?->ubicacionId;
    }

    /** Si en esa ubicación se hace el desarme de esa área. */
    public function seDesarmaAhi(int $ubicacionId, AreaDesarme $area): bool
    {
        return in_array($area->funcion(), $this->lugares->funciones($ubicacionId), true);
    }
}
