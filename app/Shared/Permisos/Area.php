<?php

declare(strict_types=1);

namespace App\Shared\Permisos;

/**
 * Áreas de arranque del cliente (§5.2). En la base son editables; acá solo se nombran
 * para que cada permiso declare a qué área pertenece (qué administrador de área lo tilda).
 */
final class Area
{
    public const string ADMINISTRACION = 'Administración';

    public const string COMPRAS = 'Compras';

    public const string PREDIO = 'Predio';

    public const string DEPOSITO_Y_LOGISTICA = 'Depósito y logística';

    public const string VENTAS = 'Ventas';

    public const string FACTURACION = 'Facturación';

    public const string DIRECCION = 'Dirección';

    public const string SISTEMA = 'Sistema';

    /** @return list<string> */
    public static function iniciales(): array
    {
        return [
            self::ADMINISTRACION, self::COMPRAS, self::PREDIO, self::DEPOSITO_Y_LOGISTICA,
            self::VENTAS, self::FACTURACION, self::DIRECCION, self::SISTEMA,
        ];
    }
}
