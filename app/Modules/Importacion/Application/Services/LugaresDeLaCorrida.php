<?php

declare(strict_types=1);

namespace App\Modules\Importacion\Application\Services;

use App\Modules\Importacion\Domain\Enums\UbicacionDeLaCorrida;
use App\Modules\Predio\Contracts\FuncionUbicacion;
use App\Modules\Predio\Contracts\Ubicaciones;
use App\Modules\Predio\Contracts\UbicacionResumen;

/**
 * Los lugares que se pueden elegir para una corrida: cualquiera de los predios propios para las posiciones (si sus
 * zonas y sectores no existen, la fila se rechaza) y los depósitos que guardan autopartes para el stock.
 */
final readonly class LugaresDeLaCorrida
{
    public function __construct(private Ubicaciones $ubicaciones) {}

    /** @return list<UbicacionResumen> */
    public function para(UbicacionDeLaCorrida $tipo): array
    {
        return match ($tipo) {
            UbicacionDeLaCorrida::Predio => $this->ubicaciones->propiasActivas(),
            UbicacionDeLaCorrida::Deposito => $this->ubicaciones->conFuncion(FuncionUbicacion::GuardaAutopartes),
        };
    }

    public function elegido(UbicacionDeLaCorrida $tipo, string $uuid): ?UbicacionResumen
    {
        foreach ($this->para($tipo) as $lugar) {
            if ($lugar->uuid === $uuid) {
                return $lugar;
            }
        }

        return null;
    }
}
