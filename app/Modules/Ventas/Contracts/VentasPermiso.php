<?php

declare(strict_types=1);

namespace App\Modules\Ventas\Contracts;

use App\Shared\Permisos\Area;
use App\Shared\Permisos\PermisoDeclarado;
use App\Shared\Permisos\PermisoDelModulo;

/**
 * Casilleros de la matriz editable que declara el módulo (ADR-004 §2; catálogo en docs/qa/matriz-roles-modulos.md).
 * Rutas: `->middleware(Permiso::requiere(VentasPermiso::X))`. El seeder del catálogo los sincroniza con la base.
 */
enum VentasPermiso: string implements PermisoDelModulo
{
    case Crear = 'ventas.crear';

    case PedirSenia = 'ventas.pedir_senia';

    case RegistrarConsulta = 'ventas.registrar_consulta';

    case AutorizarSenia = 'ventas.autorizar_senia';

    case SupervisarSenias = 'ventas.supervisar_senias';

    case ModificarPrecios = 'ventas.modificar_precios';

    case VehiculoEntero = 'ventas.vehiculo_entero';

    public function definicion(): PermisoDeclarado
    {
        return match ($this) {
            self::Crear => PermisoDeclarado::escritura($this->value, Area::VENTAS, 'Armar la venta'),
            self::PedirSenia => PermisoDeclarado::escritura($this->value, Area::VENTAS, 'Tomar la seña'),
            self::RegistrarConsulta => PermisoDeclarado::escritura($this->value, Area::VENTAS, 'Registrar la consulta de un cliente'),
            self::AutorizarSenia => PermisoDeclarado::escritura($this->value, Area::DIRECCION, 'Autorizar una seña fuera de la política'),
            self::SupervisarSenias => PermisoDeclarado::lectura($this->value, Area::DIRECCION, 'Seguir las señas por vencer'),
            self::ModificarPrecios => PermisoDeclarado::escritura($this->value, Area::DIRECCION, 'Cargar y modificar precios'),
            self::VehiculoEntero => PermisoDeclarado::escritura($this->value, Area::ADMINISTRACION, 'Vender un vehículo entero'),
        };
    }
}
