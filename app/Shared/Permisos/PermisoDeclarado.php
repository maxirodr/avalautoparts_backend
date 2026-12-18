<?php

declare(strict_types=1);

namespace App\Shared\Permisos;

use InvalidArgumentException;

/**
 * Un casillero de la matriz tal como lo declara su módulo (ADR-004 §2).
 * El área es la del cliente: define qué administrador de área lo puede tildar.
 */
final readonly class PermisoDeclarado
{
    private const string FORMATO_CLAVE = '/^[a-z0-9]+(?:_[a-z0-9]+)*(?:\.[a-z0-9]+(?:_[a-z0-9]+)*)+$/';

    public function __construct(
        public string $clave,
        public string $area,
        public TipoPermiso $tipo,
        public string $descripcion,
        public bool $protegido = false,
    ) {
        if (preg_match(self::FORMATO_CLAVE, $clave) !== 1) {
            throw new InvalidArgumentException("La clave de permiso [{$clave}] no tiene la forma modulo.accion.");
        }
    }

    public static function lectura(string $clave, string $area, string $descripcion): self
    {
        return new self($clave, $area, TipoPermiso::Lectura, $descripcion);
    }

    public static function escritura(string $clave, string $area, string $descripcion, bool $protegido = false): self
    {
        return new self($clave, $area, TipoPermiso::Escritura, $descripcion, $protegido);
    }

    public function modulo(): string
    {
        return explode('.', $this->clave, 2)[0];
    }

    public static function esClave(string $valor): bool
    {
        return preg_match(self::FORMATO_CLAVE, $valor) === 1;
    }
}
