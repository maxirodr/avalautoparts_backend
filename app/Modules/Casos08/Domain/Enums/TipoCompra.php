<?php

declare(strict_types=1);

namespace App\Modules\Casos08\Domain\Enums;

/** §6.11: la factura con la que entra. La autofactura se emite en papel y acá se registra. */
enum TipoCompra: string
{
    case FacturaCompania = 'factura_compania';
    case FacturaVendedor = 'factura_vendedor';
    case Autofactura = 'autofactura';

    public function etiqueta(): string
    {
        return match ($this) {
            self::FacturaCompania => 'Factura de la compañía',
            self::FacturaVendedor => 'Factura del vendedor',
            self::Autofactura => 'Autofactura',
        };
    }
}
