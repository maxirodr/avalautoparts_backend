<?php

declare(strict_types=1);

namespace App\Modules\Stock\Contracts;

use App\Shared\Permisos\Area;
use App\Shared\Permisos\PermisoDeclarado;
use App\Shared\Permisos\PermisoDelModulo;

/**
 * Casilleros de la matriz editable que declara el módulo (ADR-004 §2; catálogo en docs/qa/matriz-roles-modulos.md).
 * Rutas: `->middleware(Permiso::requiere(StockPermiso::X))`. El seeder del catálogo los sincroniza con la base.
 */
enum StockPermiso: string implements PermisoDelModulo
{
    case Consultar = 'stock.consultar';

    case VerPrecios = 'stock.ver_precios';

    case ConfirmarPieza = 'stock.confirmar_pieza';

    case Deposito = 'stock.deposito';

    case PegarOblea = 'stock.pegar_oblea';

    case Mover = 'stock.mover';

    case RecibirMovimiento = 'stock.recibir_movimiento';

    case RegistrarFaltante = 'stock.registrar_faltante';

    case ResolverFaltante = 'stock.resolver_faltante';

    case AprobarAjuste = 'stock.aprobar_ajuste';

    case Compactar = 'stock.compactar';

    case AutorizarCompactacion = 'stock.autorizar_compactacion';

    case ConfigurarDeposito = 'stock.configurar_deposito';

    case ConsultarTodo = 'stock.consultar_todo';

    case Equivalencias = 'stock.equivalencias';

    public function definicion(): PermisoDeclarado
    {
        return match ($this) {
            self::Consultar => PermisoDeclarado::lectura($this->value, Area::VENTAS, 'Consultar el stock en el mostrador'),
            self::VerPrecios => PermisoDeclarado::lectura($this->value, Area::VENTAS, 'Ver los precios'),
            self::ConfirmarPieza => PermisoDeclarado::escritura($this->value, Area::PREDIO, 'Confirmar o descartar las piezas sugeridas'),
            self::Deposito => PermisoDeclarado::escritura($this->value, Area::DEPOSITO_Y_LOGISTICA, 'Recibir piezas en el depósito y ubicarlas en estantería'),
            self::PegarOblea => PermisoDeclarado::escritura($this->value, Area::DEPOSITO_Y_LOGISTICA, 'Pegar la oblea a la pieza'),
            self::Mover => PermisoDeclarado::escritura($this->value, Area::DEPOSITO_Y_LOGISTICA, 'Mover piezas entre ubicaciones'),
            self::RecibirMovimiento => PermisoDeclarado::escritura($this->value, Area::DEPOSITO_Y_LOGISTICA, 'Confirmar en destino lo que llegó'),
            self::RegistrarFaltante => PermisoDeclarado::escritura($this->value, Area::DEPOSITO_Y_LOGISTICA, 'Registrar una pieza que no está donde dice'),
            self::ResolverFaltante => PermisoDeclarado::escritura($this->value, Area::DIRECCION, 'Resolver los faltantes'),
            self::AprobarAjuste => PermisoDeclarado::escritura($this->value, Area::DIRECCION, 'Aprobar ajustes de stock'),
            self::Compactar => PermisoDeclarado::escritura($this->value, Area::DEPOSITO_Y_LOGISTICA, 'Marcar un vehículo para compactar'),
            self::AutorizarCompactacion => PermisoDeclarado::escritura($this->value, Area::DIRECCION, 'Autorizar una compactación con pendientes'),
            self::ConfigurarDeposito => PermisoDeclarado::escritura($this->value, Area::DIRECCION, 'Configurar depósitos y estanterías'),
            // Para Solo lectura (§5.1): las sugeridas y los depósitos, sin los casilleros que los cambian (DN-46).
            self::ConsultarTodo => PermisoDeclarado::lectura($this->value, Area::DIRECCION, 'Mirar las piezas sugeridas y los depósitos, sin cambiar nada'),
            // §6.5: «la tabla la arman ustedes con su experiencia… y se amplía con el uso». Verla va con consultar el stock.
            self::Equivalencias => PermisoDeclarado::escritura($this->value, Area::DIRECCION, 'Armar la tabla de piezas equivalentes entre modelos'),
        };
    }
}
