<?php

declare(strict_types=1);

namespace App\Modules\Posventa\Contracts;

use App\Shared\Permisos\Area;
use App\Shared\Permisos\PermisoDeclarado;
use App\Shared\Permisos\PermisoDelModulo;

/**
 * Casilleros de la matriz editable que declara el módulo (ADR-004 §2; catálogo en docs/qa/matriz-roles-modulos.md).
 * Rutas: `->middleware(Permiso::requiere(PosventaPermiso::X))`. El seeder del catálogo los sincroniza con la base.
 */
enum PosventaPermiso: string implements PermisoDelModulo
{
    case Reclamar = 'posventa.reclamar';

    case Conformidad = 'posventa.conformidad';

    case Revisar = 'posventa.revisar';

    case AutorizarDevolucion = 'posventa.autorizar_devolucion';

    public function definicion(): PermisoDeclarado
    {
        return match ($this) {
            self::Reclamar => PermisoDeclarado::escritura($this->value, Area::VENTAS, 'Registrar reclamos de garantía'),
            self::Conformidad => PermisoDeclarado::escritura($this->value, Area::FACTURACION, 'Tomar la conformidad al entregar'),
            self::Revisar => PermisoDeclarado::escritura($this->value, Area::DIRECCION, 'Revisar los reclamos'),
            self::AutorizarDevolucion => PermisoDeclarado::escritura($this->value, Area::DIRECCION, 'Autorizar devoluciones'),
        };
    }
}
