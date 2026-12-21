<?php

declare(strict_types=1);

use App\Modules\Casos\Contracts\CasosPermiso;
use App\Modules\Casos\Http\Controllers\CasosController;
use App\Modules\Casos\Http\Controllers\CompaniasController;
use App\Modules\Casos\Http\Controllers\ExcepcionesDelCasoController;
use App\Modules\Casos\Http\Controllers\OpcionesController;
use App\Modules\Casos\Http\Controllers\PapelesDelCasoController;
use App\Modules\Casos\Http\Controllers\TransportesController;
use App\Shared\Permisos\Permiso;
use Illuminate\Support\Facades\Route;

/*
| El caso del vehículo (§6.1). Con varios permisos en `requiere` alcanza con tener uno.
*/

Route::prefix('casos')->name('casos.')->middleware('auth:sanctum')->group(function (): void {
    // Las listas las necesita quien mira la bandeja, quien da de alta y quien administra los maestros.
    Route::middleware(Permiso::requiere(CasosPermiso::Ver, CasosPermiso::Crear, CasosPermiso::Companias))->group(function (): void {
        Route::get('opciones', [OpcionesController::class, 'index'])->name('opciones');
        Route::get('marcas/{marca}/modelos', [OpcionesController::class, 'modelos'])->whereNumber('marca')->name('modelos');
        Route::get('companias', [CompaniasController::class, 'index'])->name('companias.index');
        Route::get('companias/{compania}', [CompaniasController::class, 'show'])->whereUuid('compania')->name('companias.show');
        Route::get('transportes', [TransportesController::class, 'index'])->name('transportes.index');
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

    Route::middleware(Permiso::requiere(CasosPermiso::Crear))->group(function (): void {
        Route::get('rp-propuesto', [CasosController::class, 'rpPropuesto'])->name('rp-propuesto');
        Route::post('/', [CasosController::class, 'store'])->name('store');
        Route::post('{caso}/completar', [CasosController::class, 'completar'])->whereUuid('caso')->name('completar');
    });

    Route::middleware(Permiso::requiere(...CasosPermiso::queAbrenLaFicha()))->group(function (): void {
        Route::get('/', [CasosController::class, 'index'])->name('index');
        Route::get('resumen', [CasosController::class, 'resumen'])->name('resumen');
        Route::get('{caso}', [CasosController::class, 'show'])->whereUuid('caso')->name('show');
        Route::get('{caso}/avisos', [ExcepcionesDelCasoController::class, 'avisos'])->whereUuid('caso')->name('avisos');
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
