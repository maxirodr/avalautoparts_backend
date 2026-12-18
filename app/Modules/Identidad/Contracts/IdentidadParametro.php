<?php

declare(strict_types=1);

namespace App\Modules\Identidad\Contracts;

use App\Shared\Parametros\ParametroDeclarado;
use App\Shared\Parametros\ParametroDelModulo;
use App\Shared\Parametros\TipoParametro;

/**
 * Valores de negocio configurables del módulo (modelo de datos §12), con su valor inicial.
 * null = a definir con el cliente (§8): el parámetro existe, la lectura avisa que falta cargarlo.
 * Lectura: `app(Parametros::class)->dias(IdentidadParametro::X)`. Dinero en centavos.
 */
enum IdentidadParametro: string implements ParametroDelModulo
{
    case SesionHorasTurno = 'identidad.sesion.horas_turno';

    public function definicion(): ParametroDeclarado
    {
        return match ($this) {
            self::SesionHorasTurno => new ParametroDeclarado($this->value, TipoParametro::Entero, 12, 'Horas que una sesión queda abierta (el celular queda recordado por turno)'),
        };
    }
}
