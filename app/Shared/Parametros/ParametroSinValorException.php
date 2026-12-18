<?php

declare(strict_types=1);

namespace App\Shared\Parametros;

use App\Shared\Exceptions\ReglaDeNegocioException;

/** El parámetro existe pero su valor inicial todavía no se acordó con el cliente (§8). */
final class ParametroSinValorException extends ReglaDeNegocioException
{
    public function __construct(public readonly string $clave, string $descripcion)
    {
        parent::__construct(
            'parametro_sin_valor',
            "Falta configurar «{$descripcion}». Pedile al administrador del sistema que cargue el valor.",
        );
    }
}
