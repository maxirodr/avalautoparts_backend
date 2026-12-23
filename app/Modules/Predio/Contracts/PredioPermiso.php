<?php

declare(strict_types=1);

namespace App\Modules\Predio\Contracts;

use App\Shared\Permisos\Area;
use App\Shared\Permisos\PermisoDeclarado;
use App\Shared\Permisos\PermisoDelModulo;

/**
 * Casilleros de la matriz editable que declara el módulo (ADR-004 §2; catálogo en docs/qa/matriz-roles-modulos.md).
 * Rutas: `->middleware(Permiso::requiere(PredioPermiso::X))`. El seeder del catálogo los sincroniza con la base.
 */
enum PredioPermiso: string implements PermisoDelModulo
{
    case Recibir = 'predio.recibir';

    case Ubicar = 'predio.ubicar';

    case CambiarUbicacion = 'predio.cambiar_ubicacion';

    case Configurar = 'predio.configurar';

    case Planificar = 'predio.planificar';

    case Consultar = 'predio.consultar';

    public function definicion(): PermisoDeclarado
    {
        return match ($this) {
            self::Recibir => PermisoDeclarado::escritura($this->value, Area::PREDIO, 'Recibir el vehículo en el predio'),
            self::Ubicar => PermisoDeclarado::escritura($this->value, Area::PREDIO, 'Ubicar el vehículo en zona y sector'),
            self::CambiarUbicacion => PermisoDeclarado::escritura($this->value, Area::PREDIO, 'Cambiar la ubicación de un vehículo'),
            self::Configurar => PermisoDeclarado::escritura($this->value, Area::DIRECCION, 'Configurar zonas, sectores y sus topes'),
            self::Planificar => PermisoDeclarado::escritura($this->value, Area::DIRECCION, 'Planificar la ocupación del predio'),
            // Para Solo lectura, que «ve todo y no modifica nada» (§5.1): los otros cinco cambian algo (DN-46).
            self::Consultar => PermisoDeclarado::lectura($this->value, Area::DIRECCION, 'Mirar el predio, sus recepciones y su configuración, sin cambiar nada'),
        };
    }
}
