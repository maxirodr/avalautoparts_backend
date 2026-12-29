<?php

declare(strict_types=1);

use App\Modules\Casos\Contracts\CasosPermiso;
use App\Modules\Casos\Http\Controllers\BateasController;
use App\Modules\Casos\Http\Controllers\CasosController;
use App\Modules\Casos\Http\Controllers\CompaniasController;
use App\Modules\Casos\Http\Controllers\ExcepcionesDelCasoController;
use App\Modules\Casos\Http\Controllers\ExportarCasosController;
use App\Modules\Casos\Http\Controllers\OpcionesController;
use App\Modules\Casos\Http\Controllers\PagosController;
use App\Modules\Casos\Http\Controllers\PapelesDelCasoController;
use App\Modules\Casos\Http\Controllers\TransportesController;
use App\Modules\Casos\Http\Controllers\TrasladosController;
use App\Shared\Permisos\Permiso;
use Illuminate\Support\Facades\Route;

/*
| El caso del vehículo (§6.1). Con varios permisos en `requiere` alcanza con tener uno.
*/

Route::prefix('casos')->name('casos.')->middleware('auth:sanctum')->group(function (): void {
    Route::get('transportes', [TransportesController::class, 'index'])->name('transportes.index')->middleware(Permiso::requiere(
        CasosPermiso::Ver, CasosPermiso::Crear, CasosPermiso::Companias, CasosPermiso::Trasladar,
    ));

    // Las listas para leer la bandeja y la ficha: también quien entra a decidir sobre un caso (DN-22).
    Route::get('opciones', [OpcionesController::class, 'index'])->name('opciones')->middleware(Permiso::requiere(
        CasosPermiso::Crear, CasosPermiso::Companias, ...CasosPermiso::queAbrenLaFicha(),
    ));

    // Las listas para cargar las necesita quien mira la bandeja, quien da de alta y quien administra los maestros.
    Route::middleware(Permiso::requiere(CasosPermiso::Ver, CasosPermiso::Crear, CasosPermiso::Companias))->group(function (): void {
        Route::get('marcas/{marca}/modelos', [OpcionesController::class, 'modelos'])->whereNumber('marca')->name('modelos');
        Route::get('companias', [CompaniasController::class, 'index'])->name('companias.index');
        Route::get('companias/{compania}', [CompaniasController::class, 'show'])->whereUuid('compania')->name('companias.show');
    });

    Route::middleware(Permiso::requiere(CasosPermiso::Companias))->group(function (): void {
        Route::post('companias', [CompaniasController::class, 'store'])->name('companias.store');
        Route::put('companias/{compania}', [CompaniasController::class, 'update'])->whereUuid('compania')->name('companias.update');
        Route::post('companias/{compania}/tramitadores', [CompaniasController::class, 'agregarTramitador'])->whereUuid('compania')->name('tramitadores.store');
        Route::put('companias/{compania}/tramitadores/{tramitador}', [CompaniasController::class, 'editarTramitador'])
            ->whereUuid(['compania', 'tramitador'])->name('tramitadores.update');
        Route::post('transportes', [TransportesController::class, 'store'])->name('transportes.store');
        Route::put('transportes/{transporte}', [TransportesController::class, 'update'])->whereUuid('transporte')->name('transportes.update');
    });

    // Mirar el RP que se propone no lo consume: lo ve también quien solo consulta.
    Route::get('rp-propuesto', [CasosController::class, 'rpPropuesto'])->name('rp-propuesto')
        ->middleware(Permiso::requiere(CasosPermiso::Crear, CasosPermiso::Ver));

    Route::middleware(Permiso::requiere(CasosPermiso::Crear))->group(function (): void {
        Route::post('/', [CasosController::class, 'store'])->name('store');
        Route::post('{caso}/completar', [CasosController::class, 'completar'])->whereUuid('caso')->name('completar');
    });

    Route::middleware(Permiso::requiere(...CasosPermiso::queAbrenLaFicha()))->group(function (): void {
        Route::get('/', [CasosController::class, 'index'])->name('index');
        Route::get('resumen', [CasosController::class, 'resumen'])->name('resumen');
        Route::get('{caso}', [CasosController::class, 'show'])->whereUuid('caso')->name('show');
        Route::get('{caso}/avisos', [ExcepcionesDelCasoController::class, 'avisos'])->whereUuid('caso')->name('avisos');
    });

    // Traslados, bateas y dónde está cada vehículo (§6.1): administración y logística registran; supervisión mira.
    Route::middleware(Permiso::requiere(CasosPermiso::Trasladar, CasosPermiso::Logistica, ...CasosPermiso::queAbrenLaFicha()))->group(function (): void {
        Route::get('logistica/vehiculos', [TrasladosController::class, 'vehiculos'])->name('logistica.vehiculos');
        Route::get('logistica/lugares-libres', [TrasladosController::class, 'lugaresLibres'])->name('logistica.lugares');
        Route::get('traslados', [TrasladosController::class, 'index'])->name('traslados.index');
        Route::get('traslados/{traslado}', [TrasladosController::class, 'show'])->whereUuid('traslado')->name('traslados.show');
        Route::get('bateas', [BateasController::class, 'index'])->name('bateas.index');
        Route::get('bateas/{batea}', [BateasController::class, 'show'])->whereUuid('batea')->name('bateas.show');
    });

    // Emitir, corregir y anular traslados y bateas es de Administración (H-ADM-05/06, H-LOG-11).
    Route::middleware(Permiso::requiere(CasosPermiso::Trasladar))->group(function (): void {
        Route::post('{caso}/traslados', [TrasladosController::class, 'store'])->whereUuid('caso')->name('traslados.store');
        Route::post('traslados/{traslado}/tramos', [TrasladosController::class, 'agregarTramo'])->whereUuid('traslado')->name('traslados.tramos.store');
        Route::put('tramos/{tramo}', [TrasladosController::class, 'corregirTramo'])->whereUuid('tramo')->name('tramos.update');
        Route::post('tramos/{tramo}/cancelar', [TrasladosController::class, 'cancelar'])->whereUuid('tramo')->name('tramos.cancelar');
        Route::post('bateas', [BateasController::class, 'store'])->name('bateas.store');
        Route::put('bateas/{batea}', [BateasController::class, 'update'])->whereUuid('batea')->name('bateas.update');
        Route::post('bateas/{batea}/cancelar', [BateasController::class, 'cancelar'])->whereUuid('batea')->name('bateas.cancelar');
    });

    // La salida y la llegada también las registran los choferes de grúa, que cambian la ubicación del vehículo (DH-26).
    Route::middleware(Permiso::requiere(CasosPermiso::Trasladar, CasosPermiso::Logistica))->group(function (): void {
        Route::post('tramos/{tramo}/salida', [TrasladosController::class, 'salida'])->whereUuid('tramo')->name('tramos.salida');
        Route::post('tramos/{tramo}/llegada', [TrasladosController::class, 'llegada'])->whereUuid('tramo')->name('tramos.llegada');
        Route::post('bateas/{batea}/salida', [BateasController::class, 'salida'])->whereUuid('batea')->name('bateas.salida');
        Route::post('bateas/{batea}/llegada', [BateasController::class, 'llegada'])->whereUuid('batea')->name('bateas.llegada');
    });

    // La plata del vehículo (§6.1).
    Route::middleware(Permiso::requiere(CasosPermiso::VerCostos))->group(function (): void {
        Route::get('exportar', ExportarCasosController::class)->name('exportar');
        Route::get('facturas', [PagosController::class, 'facturas'])->name('facturas.index');
        Route::get('ordenes-pago', [PagosController::class, 'ordenes'])->name('ordenes-pago.index');
    });

    Route::middleware(Permiso::requiere(CasosPermiso::Pagos))->group(function (): void {
        Route::put('{caso}/costo', [PagosController::class, 'guardarCosto'])->whereUuid('caso')->name('costo.update');
        Route::post('{caso}/gastos', [PagosController::class, 'agregarGasto'])->whereUuid('caso')->name('gastos.store');
        Route::delete('{caso}/gastos/{gasto}', [PagosController::class, 'quitarGasto'])->whereUuid(['caso', 'gasto'])->name('gastos.destroy');
        Route::post('facturas', [PagosController::class, 'crearFactura'])->name('facturas.store');
        Route::put('facturas/{factura}', [PagosController::class, 'editarFactura'])->whereUuid('factura')->name('facturas.update');
        Route::post('ordenes-pago', [PagosController::class, 'confirmarOrden'])->name('ordenes-pago.store');
    });

    Route::middleware(Permiso::requiere(CasosPermiso::Editar))->group(function (): void {
        Route::put('{caso}', [CasosController::class, 'update'])->whereUuid('caso')->name('update');
        Route::post('{caso}/movimientos', [CasosController::class, 'registrarHito'])->whereUuid('caso')->name('movimientos.store');
        Route::post('{caso}/fotos', [PapelesDelCasoController::class, 'subirFoto'])->whereUuid('caso')->name('fotos.store');
        Route::put('{caso}/fotos/{foto}/encuadre', [PapelesDelCasoController::class, 'encuadrar'])->whereUuid(['caso', 'foto'])->name('fotos.encuadre');
    });

    // La anulación la autoriza un superior en `identidad/autorizaciones` (E1-IDE-08).
    Route::post('{caso}/anulacion', [ExcepcionesDelCasoController::class, 'pedirAnulacion'])->whereUuid('caso')
        ->middleware(Permiso::requiere(CasosPermiso::Anular))->name('anulacion.store');
    Route::post('{caso}/complicado', [ExcepcionesDelCasoController::class, 'marcarComplicado'])->whereUuid('caso')
        ->middleware(Permiso::requiere(CasosPermiso::MarcarComplicado))->name('complicado.store');
    Route::delete('{caso}/complicado', [ExcepcionesDelCasoController::class, 'levantarComplicado'])->whereUuid('caso')
        ->middleware(Permiso::requiere(CasosPermiso::LevantarComplicado))->name('complicado.destroy');

    Route::post('{caso}/documentos', [PapelesDelCasoController::class, 'subirDocumento'])->whereUuid('caso')
        ->middleware(Permiso::requiere(CasosPermiso::Documentos))->name('documentos.store');
});
