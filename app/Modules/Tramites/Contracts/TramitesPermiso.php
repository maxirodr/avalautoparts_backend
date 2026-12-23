<?php

declare(strict_types=1);

namespace App\Modules\Tramites\Contracts;

use App\Shared\Permisos\Area;
use App\Shared\Permisos\PermisoDeclarado;
use App\Shared\Permisos\PermisoDelModulo;

/**
 * Casilleros de la matriz editable que declara el módulo (ADR-004 §2; catálogo en docs/qa/matriz-roles-modulos.md).
 * Rutas: `->middleware(Permiso::requiere(TramitesPermiso::X))`. El seeder del catálogo los sincroniza con la base.
 */
enum TramitesPermiso: string implements PermisoDelModulo
{
    case Gestionar = 'tramites.gestionar';

    case Finalizar = 'tramites.finalizar';

    case Importar = 'tramites.importar';

    case Obleas = 'tramites.obleas';

    case Catalogo = 'tramites.catalogo';

    case PedirUrgente = 'tramites.pedir_urgente';

    case AutorizarExcepcion = 'tramites.autorizar_excepcion';

    case Consultar = 'tramites.consultar';

    case Seguir = 'tramites.seguir';

    public function definicion(): PermisoDeclarado
    {
        return match ($this) {
            self::Gestionar => PermisoDeclarado::escritura($this->value, Area::ADMINISTRACION, 'Gestionar la baja ante el ente'),
            self::Finalizar => PermisoDeclarado::escritura($this->value, Area::ADMINISTRACION, 'Registrar la aprobación y el fin del trámite'),
            self::Importar => PermisoDeclarado::escritura($this->value, Area::ADMINISTRACION, 'Importar la planilla del ente'),
            self::Obleas => PermisoDeclarado::escritura($this->value, Area::ADMINISTRACION, 'Llevar el stock de obleas'),
            self::Catalogo => PermisoDeclarado::escritura($this->value, Area::ADMINISTRACION, 'Mantener el catálogo oficial de piezas'),
            self::PedirUrgente => PermisoDeclarado::escritura($this->value, Area::VENTAS, 'Pedir con urgencia un trámite'),
            self::AutorizarExcepcion => PermisoDeclarado::escritura($this->value, Area::DIRECCION, 'Autorizar una excepción del trámite sin finalizar'),
            self::Seguir => PermisoDeclarado::lectura($this->value, Area::DIRECCION, 'Seguir los trámites de baja, sus planillas y el stock de obleas, sin las compras'),
            self::Consultar => PermisoDeclarado::lectura($this->value, Area::ADMINISTRACION, 'Consultar los trámites de baja, sus planillas, el catálogo y el stock de obleas'),
        };
    }
}
