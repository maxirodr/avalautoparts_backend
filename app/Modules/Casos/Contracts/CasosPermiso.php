<?php

declare(strict_types=1);

namespace App\Modules\Casos\Contracts;

use App\Shared\Permisos\Area;
use App\Shared\Permisos\PermisoDeclarado;
use App\Shared\Permisos\PermisoDelModulo;

/**
 * Casilleros de la matriz editable que declara el módulo (ADR-004 §2; catálogo en docs/qa/matriz-roles-modulos.md).
 * Rutas: `->middleware(Permiso::requiere(CasosPermiso::X))`. El seeder del catálogo los sincroniza con la base.
 */
enum CasosPermiso: string implements PermisoDelModulo
{
    case Ver = 'casos.ver';

    case VerCostos = 'casos.ver_costos';

    case Crear = 'casos.crear';

    case Editar = 'casos.editar';

    case Documentos = 'casos.documentos';

    case Companias = 'casos.companias';

    case Trasladar = 'casos.trasladar';

    case Pagos = 'casos.pagos';

    case Anular = 'casos.anular';

    case AutorizarAnulacion = 'casos.autorizar_anulacion';

    case Logistica = 'casos.logistica';

    case MandarDesarmar = 'casos.mandar_desarmar';

    case MarcarComplicado = 'casos.marcar_complicado';

    case LevantarComplicado = 'casos.levantar_complicado';

    /**
     * Con cuáles se abre la ficha: quien autoriza una anulación o marca un caso complicado tiene que ver el caso
     * sobre el que decide, aunque su rol no tenga el casillero de ver casos.
     *
     * @return list<self>
     */
    public static function queAbrenLaFicha(): array
    {
        return [self::Ver, self::AutorizarAnulacion, self::MarcarComplicado, self::LevantarComplicado];
    }

    public function definicion(): PermisoDeclarado
    {
        return match ($this) {
            self::Ver => PermisoDeclarado::lectura($this->value, Area::ADMINISTRACION, 'Ver el caso del vehículo y su ficha'),
            self::VerCostos => PermisoDeclarado::lectura($this->value, Area::ADMINISTRACION, 'Ver el costo del vehículo'),
            self::Crear => PermisoDeclarado::escritura($this->value, Area::ADMINISTRACION, 'Dar de alta el caso y asignar el RP'),
            self::Editar => PermisoDeclarado::escritura($this->value, Area::ADMINISTRACION, 'Corregir los datos del caso y de la ficha'),
            self::Documentos => PermisoDeclarado::escritura($this->value, Area::ADMINISTRACION, 'Cargar los documentos del caso'),
            self::Companias => PermisoDeclarado::escritura($this->value, Area::ADMINISTRACION, 'Administrar compañías, tramitadores, transportes y grúas'),
            self::Trasladar => PermisoDeclarado::escritura($this->value, Area::ADMINISTRACION, 'Registrar traslados y bateas'),
            self::Pagos => PermisoDeclarado::escritura($this->value, Area::COMPRAS, 'Registrar pagos, facturas del proveedor y órdenes de pago'),
            self::Anular => PermisoDeclarado::escritura($this->value, Area::ADMINISTRACION, 'Pedir la anulación de un caso'),
            self::AutorizarAnulacion => PermisoDeclarado::escritura($this->value, Area::DIRECCION, 'Autorizar la anulación de un caso'),
            self::Logistica => PermisoDeclarado::escritura($this->value, Area::DEPOSITO_Y_LOGISTICA, 'Usar la pantalla de logística de vehículos'),
            self::MandarDesarmar => PermisoDeclarado::escritura($this->value, Area::DEPOSITO_Y_LOGISTICA, 'Mandar un vehículo a desarmar'),
            self::MarcarComplicado => PermisoDeclarado::escritura($this->value, Area::DIRECCION, 'Marcar «caso complicado»', protegido: true),
            self::LevantarComplicado => PermisoDeclarado::escritura($this->value, Area::DIRECCION, 'Levantar la marca de «caso complicado»', protegido: true),
        };
    }
}
