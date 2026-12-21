<?php

declare(strict_types=1);

namespace App\Modules\Predio\Application\Services;

use App\Modules\Predio\Contracts\PredioParametro;
use App\Modules\Predio\Domain\Enums\MarcaFisica;
use App\Shared\Parametros\Parametros;

/**
 * Qué marca física distingue a un vehículo con y sin documentación (§6.2). La regla la termina de definir el cliente
 * (§8, DN-20): qué tipos de caso llevan la patente es configurable. Sin tipo todavía (por identificar), no se afirma nada.
 */
final readonly class MarcaDelVehiculo
{
    public function __construct(private Parametros $parametros) {}

    public function de(?string $tipoCaso): ?MarcaFisica
    {
        if ($tipoCaso === null) {
            return null;
        }

        return in_array($tipoCaso, $this->parametros->lista(PredioParametro::TiposConPatentePintada), true)
            ? MarcaFisica::Patente
            : MarcaFisica::Rp;
    }
}
