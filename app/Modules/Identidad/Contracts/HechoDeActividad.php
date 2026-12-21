<?php

declare(strict_types=1);

namespace App\Modules\Identidad\Contracts;

use App\Shared\Auth\Actor;
use InvalidArgumentException;

/**
 * Una línea del registro de actividad. `accion` es un código estable (`stock.aviso_omitido`); `descripcion`,
 * lo que lee el cliente ("Pidió el desarme con el aviso de stock a la vista"). `detalle`: nunca contraseñas
 * ni datos sensibles (CUIT, DNI, dominio, motor, chasis).
 */
final readonly class HechoDeActividad
{
    public const array RESULTADOS = ['ok', 'denegado', 'error'];

    /** @param  array<string, mixed>  $detalle */
    public function __construct(
        public string $accion,
        public string $descripcion,
        public Actor $actor,
        public string $resultado = 'ok',
        public bool $excepcion = false,
        public ?string $entidad = null,
        public ?string $entidadUuid = null,
        public array $detalle = [],
    ) {
        if (preg_match('/^[a-z0-9_]+(\.[a-z0-9_]+)+$/', $accion) !== 1 || strlen($accion) > 80) {
            throw new InvalidArgumentException("La acción [{$accion}] no tiene la forma modulo.hecho.");
        }
        if (! in_array($resultado, self::RESULTADOS, true)) {
            throw new InvalidArgumentException("El resultado [{$resultado}] no es ok, denegado ni error.");
        }
    }
}
