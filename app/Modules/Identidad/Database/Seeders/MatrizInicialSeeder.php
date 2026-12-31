<?php

declare(strict_types=1);

namespace App\Modules\Identidad\Database\Seeders;

use App\Modules\Identidad\Domain\Models\Area;
use App\Modules\Identidad\Domain\Models\Permiso;
use App\Modules\Identidad\Domain\Models\Rol;
use App\Modules\Identidad\Events\PermisosCambiados;
use App\Shared\Permisos\Area as AreaInicial;
use App\Shared\Permisos\TipoPermiso;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * La primera matriz (§5.2 "nosotros proponemos la primera matriz… y ustedes la corrigen"):
 * los ocho roles de §5.1, el perfil de solo lectura y el colaborador externo (existe, no se activa).
 * Sale del catálogo de docs/qa/matriz-roles-modulos.md. Corre **una sola vez**: si ya hay roles,
 * la matriz es del cliente y no se toca. Los "ajustes puntuales" de ese catálogo no son del rol: van por persona.
 * Este es el único lugar del código con nombres de rol (son datos iniciales, no reglas).
 */
final class MatrizInicialSeeder extends Seeder
{
    /** @var array<string, array{area: string, fijo?: bool, permisos: list<string>}> */
    private const array ROLES = [
        'Administrador' => ['area' => AreaInicial::SISTEMA, 'fijo' => true, 'permisos' => [
            'avisos.configurar', 'identidad.administrar_todo', 'identidad.delegar', 'identidad.franjas',
            'identidad.permisos_protegidos', 'identidad.roles', 'identidad.usuarios', 'identidad.ver_actividad',
            'importacion.ejecutar', 'parametros.editar',
        ]],
        'Predio' => ['area' => AreaInicial::PREDIO, 'permisos' => [
            'ordenes.rechazar', 'ordenes.trabajar', 'predio.cambiar_ubicacion', 'predio.recibir', 'predio.ubicar',
            'stock.confirmar_pieza',
        ]],
        'Buscador' => ['area' => AreaInicial::PREDIO, 'permisos' => [
            'ordenes.rechazar', 'ordenes.responder_consulta', 'ordenes.trabajar', 'stock.confirmar_pieza', 'stock.consultar',
            'stock.registrar_faltante',
        ]],
        'Vendedor' => ['area' => AreaInicial::VENTAS, 'permisos' => [
            'ordenes.consultar', 'ordenes.crear', 'ordenes.ver_propias', 'posventa.reclamar', 'stock.consultar',
            'stock.ver_precios', 'tramites.pedir_urgente', 'ventas.crear', 'ventas.pedir_senia', 'ventas.registrar_consulta',
        ]],
        'Depósito y logística' => ['area' => AreaInicial::DEPOSITO_Y_LOGISTICA, 'permisos' => [
            'casos.logistica', 'ordenes.mover_vehiculo', 'posventa.conformidad', 'predio.cambiar_ubicacion',
            'stock.confirmar_pieza', 'stock.consultar', 'stock.deposito', 'stock.mover', 'stock.pegar_oblea',
            'stock.recibir_movimiento', 'stock.registrar_faltante',
        ]],
        'Administración' => ['area' => AreaInicial::ADMINISTRACION, 'permisos' => [
            'casos.anular', 'casos.companias', 'casos.crear', 'casos.documentos', 'casos.editar', 'casos.pagos',
            'casos.trasladar', 'casos.ver', 'casos.ver_costos', 'casos08.gestionar', 'facturacion.conciliar',
            'facturacion.gastos', 'facturacion.razones_sociales', 'libros.imprimir', 'tramites.catalogo',
            'tramites.finalizar', 'tramites.gestionar', 'tramites.importar', 'tramites.obleas', 'ventas.vehiculo_entero',
        ]],
        'Facturación' => ['area' => AreaInicial::FACTURACION, 'permisos' => [
            'facturacion.cierre_caja', 'facturacion.cobrar', 'facturacion.cuenta_corriente', 'facturacion.emitir',
            'facturacion.nota_credito', 'facturacion.pendientes', 'facturacion.remito', 'facturacion.ver_otras_sucursales',
            'posventa.conformidad',
        ]],
        'Supervisión y dirección' => ['area' => AreaInicial::DIRECCION, 'permisos' => [
            'casos.autorizar_anulacion', 'casos.levantar_complicado', 'casos.mandar_desarmar', 'casos.marcar_complicado', 'casos08.decidir_desarme',
            'facturacion.ver_cierres', 'identidad.ver_actividad', 'ordenes.autorizar_prioridad', 'ordenes.reasignar',
            'ordenes.ver_todas', 'panel.ver', 'posventa.autorizar_devolucion', 'posventa.revisar', 'predio.configurar',
            'predio.planificar', 'stock.aprobar_ajuste', 'stock.autorizar_compactacion', 'stock.compactar',
            'stock.configurar_deposito', 'stock.consultar', 'stock.equivalencias', 'stock.resolver_faltante', 'tramites.autorizar_excepcion', 'tramites.seguir', 'ventas.autorizar_senia',
            'ventas.modificar_precios', 'ventas.supervisar_senias',
        ]],
    ];

    public const string SOLO_LECTURA = 'Solo lectura';

    public const string COLABORADOR_EXTERNO = 'Colaborador externo';

    public function run(): void
    {
        if (Rol::query()->exists()) {
            return;
        }

        DB::transaction(function (): void {
            $permisos = Permiso::query()->where('obsoleto', false)->get();

            foreach (self::ROLES as $nombre => $definicion) {
                $rol = $this->crearRol($nombre, $definicion['area'], fijo: $definicion['fijo'] ?? false);
                $rol->permisos()->sync($permisos->whereIn('clave', $definicion['permisos'])->pluck('id')->all());
            }

            // "Ve todo y no modifica nada" (§5.1): todos los casilleros de lectura.
            $soloLectura = $this->crearRol(self::SOLO_LECTURA, AreaInicial::DIRECCION, soloLectura: true);
            $soloLectura->permisos()->sync($permisos->filter(fn (Permiso $p): bool => $p->tipo === TipoPermiso::Lectura)->pluck('id')->all());

            // Existe pero no se activa hasta que lo pidan (§5.1): sin permisos y desactivado.
            $this->crearRol(self::COLABORADOR_EXTERNO, null, externo: true, activo: false);
        });

        event(new PermisosCambiados('matriz_inicial'));
    }

    private function crearRol(string $nombre, ?string $area, bool $fijo = false, bool $soloLectura = false, bool $externo = false, bool $activo = true): Rol
    {
        return Rol::query()->create([
            'nombre' => $nombre,
            'area_id' => $area === null ? null : Area::query()->where('nombre', $area)->value('id'),
            'fijo' => $fijo,
            'solo_lectura' => $soloLectura,
            'externo' => $externo,
            'activo' => $activo,
        ]);
    }
}
