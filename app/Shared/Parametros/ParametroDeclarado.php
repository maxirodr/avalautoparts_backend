<?php

declare(strict_types=1);

namespace App\Shared\Parametros;

use InvalidArgumentException;

/**
 * Un valor de negocio configurable tal como lo declara su módulo (modelo de datos §12).
 * `valorInicial` null = "a definir con el cliente" (§8): el parámetro existe desde el día uno sin valor.
 * `mientrasSinDefinir` cuenta qué deja de hacer el sistema hasta que se cargue: el panel lo muestra.
 */
final readonly class ParametroDeclarado
{
    public function __construct(
        public string $clave,
        public TipoParametro $tipo,
        public mixed $valorInicial,
        public string $descripcion,
        public ?string $mientrasSinDefinir = null,
    ) {
        if ($valorInicial !== null && ! $tipo->admite($valorInicial)) {
            throw new InvalidArgumentException("El valor inicial del parámetro [{$clave}] no es un {$tipo->value} válido.");
        }
    }

    public function modulo(): string
    {
        return explode('.', $this->clave, 2)[0];
    }
}
