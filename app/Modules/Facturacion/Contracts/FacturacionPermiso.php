<?php

declare(strict_types=1);

namespace App\Modules\Facturacion\Contracts;

use App\Shared\Permisos\Area;
use App\Shared\Permisos\PermisoDeclarado;
use App\Shared\Permisos\PermisoDelModulo;

/**
 * Casilleros de la matriz editable que declara el módulo (ADR-004 §2; catálogo en docs/qa/matriz-roles-modulos.md).
 * Rutas: `->middleware(Permiso::requiere(FacturacionPermiso::X))`. El seeder del catálogo los sincroniza con la base.
 */
enum FacturacionPermiso: string implements PermisoDelModulo
{
    case Cobrar = 'facturacion.cobrar';

    case Emitir = 'facturacion.emitir';

    case NotaCredito = 'facturacion.nota_credito';

    case Remito = 'facturacion.remito';

    case Pendientes = 'facturacion.pendientes';

    case CuentaCorriente = 'facturacion.cuenta_corriente';

    case CierreCaja = 'facturacion.cierre_caja';

    case VerOtrasSucursales = 'facturacion.ver_otras_sucursales';

    case VerCierres = 'facturacion.ver_cierres';

    case Conciliar = 'facturacion.conciliar';

    case Gastos = 'facturacion.gastos';

    case RazonesSociales = 'facturacion.razones_sociales';

    public function definicion(): PermisoDeclarado
    {
        return match ($this) {
            self::Cobrar => PermisoDeclarado::escritura($this->value, Area::FACTURACION, 'Cobrar (cada cajero, lo de su sucursal)'),
            self::Emitir => PermisoDeclarado::escritura($this->value, Area::FACTURACION, 'Facturar (cada cajero, lo de su sucursal)'),
            self::NotaCredito => PermisoDeclarado::escritura($this->value, Area::FACTURACION, 'Hacer notas de crédito'),
            self::Remito => PermisoDeclarado::escritura($this->value, Area::FACTURACION, 'Hacer el remito de entrega'),
            self::Pendientes => PermisoDeclarado::escritura($this->value, Area::FACTURACION, 'Resolver los comprobantes pendientes'),
            self::CuentaCorriente => PermisoDeclarado::escritura($this->value, Area::FACTURACION, 'Llevar la cuenta corriente de los clientes'),
            self::CierreCaja => PermisoDeclarado::escritura($this->value, Area::FACTURACION, 'Cerrar la caja'),
            self::VerOtrasSucursales => PermisoDeclarado::lectura($this->value, Area::FACTURACION, 'Consultar las operaciones de las otras sucursales'),
            self::VerCierres => PermisoDeclarado::lectura($this->value, Area::DIRECCION, 'Ver los cierres de caja'),
            self::Conciliar => PermisoDeclarado::escritura($this->value, Area::ADMINISTRACION, 'Conciliar los extractos bancarios'),
            self::Gastos => PermisoDeclarado::escritura($this->value, Area::ADMINISTRACION, 'Registrar los gastos generales'),
            self::RazonesSociales => PermisoDeclarado::escritura($this->value, Area::ADMINISTRACION, 'Administrar las razones sociales'),
        };
    }
}
