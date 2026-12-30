<?php

declare(strict_types=1);

namespace App\Modules\Ordenes\Contracts;

use App\Shared\Permisos\Area;
use App\Shared\Permisos\PermisoDeclarado;
use App\Shared\Permisos\PermisoDelModulo;

/**
 * Casilleros de la matriz editable que declara el módulo (ADR-004 §2; catálogo en docs/qa/matriz-roles-modulos.md).
 * Rutas: `->middleware(Permiso::requiere(OrdenesPermiso::X))`. El seeder del catálogo los sincroniza con la base.
 */
enum OrdenesPermiso: string implements PermisoDelModulo
{
    case Crear = 'ordenes.crear';

    case Consultar = 'ordenes.consultar';

    case VerPropias = 'ordenes.ver_propias';

    case VerTodas = 'ordenes.ver_todas';

    case Trabajar = 'ordenes.trabajar';

    case Rechazar = 'ordenes.rechazar';

    case ResponderConsulta = 'ordenes.responder_consulta';

    case MoverVehiculo = 'ordenes.mover_vehiculo';

    case AutorizarPrioridad = 'ordenes.autorizar_prioridad';

    case Reasignar = 'ordenes.reasignar';

    public function definicion(): PermisoDeclarado
    {
        return match ($this) {
            self::Crear => PermisoDeclarado::escritura($this->value, Area::VENTAS, 'Pedir una orden de desarme'),
            // Mandar la consulta escribe (el hilo con el buscador): no es de los que mira Solo lectura.
            self::Consultar => PermisoDeclarado::escritura($this->value, Area::VENTAS, 'Consultar una pieza al buscador'),
            self::VerPropias => PermisoDeclarado::lectura($this->value, Area::VENTAS, 'Ver las órdenes y consultas propias'),
            self::VerTodas => PermisoDeclarado::lectura($this->value, Area::DIRECCION, 'Ver todas las órdenes'),
            self::Trabajar => PermisoDeclarado::escritura($this->value, Area::PREDIO, 'Tomar y cerrar una orden en el predio'),
            self::Rechazar => PermisoDeclarado::escritura($this->value, Area::PREDIO, 'Rechazar una orden'),
            self::ResponderConsulta => PermisoDeclarado::escritura($this->value, Area::PREDIO, 'Responder una consulta con foto y estado'),
            self::MoverVehiculo => PermisoDeclarado::escritura($this->value, Area::DEPOSITO_Y_LOGISTICA, 'Hacer los pedidos de movimiento de vehículos'),
            self::AutorizarPrioridad => PermisoDeclarado::escritura($this->value, Area::DIRECCION, 'Autorizar pasar el límite de prioridad'),
            self::Reasignar => PermisoDeclarado::escritura($this->value, Area::DIRECCION, 'Reasignar órdenes'),
        };
    }
}
