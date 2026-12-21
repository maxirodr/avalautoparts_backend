<?php

declare(strict_types=1);

namespace App\Modules\Casos08\Application\Services;

use App\Modules\Casos08\Contracts\Casos08Parametro;
use App\Shared\Parametros\Parametros;
use App\Shared\Parametros\ParametroSinValorException;

/** Los plazos los decide el cliente (§6.11, §8): mientras no estén cargados, no vence nada ni sale ningún aviso. */
final readonly class PlazosDel08
{
    public function __construct(private Parametros $parametros) {}

    public function dias(Casos08Parametro $plazo): ?int
    {
        try {
            return $this->parametros->dias($plazo);
        } catch (ParametroSinValorException) {
            return null;
        }
    }

    /** Desde cuántas centésimas de cuota para abajo la exención está mal otorgada, si el vehículo no tiene un valor propio. */
    public function exencionAvisaHasta(): ?int
    {
        $cuotas = $this->dias(Casos08Parametro::ExencionAvisaHastaCuotas);

        return $cuotas === null ? null : $cuotas * 100;
    }

    public function denunciaSiempre(): bool
    {
        try {
            return $this->parametros->booleano(Casos08Parametro::DenunciaVentaObligatoria);
        } catch (ParametroSinValorException) {
            return false;
        }
    }
}
