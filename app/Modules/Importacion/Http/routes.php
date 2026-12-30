<?php

declare(strict_types=1);

use App\Modules\Importacion\Contracts\ImportacionPermiso;
use App\Modules\Importacion\Http\Controllers\CorridasController;
use App\Modules\Importacion\Http\Controllers\NumeracionRpController;
use App\Modules\Importacion\Http\Controllers\TiposController;
use App\Modules\Importacion\Http\Controllers\VentasPendientesController;
use App\Shared\Permisos\Permiso;
use Illuminate\Support\Facades\Route;

/*
| Herramienta de importación (§10, H-SIS-15, E1-IMP-06): todo con `importacion.ejecutar`, que de arranque tiene el
| Administrador del sistema y se suma por ajuste puntual a la persona designada. También la carga diaria de ventas
| (E1-IMP-07) y el día del cambio del RP (E1-IMP-08).
*/

Route::prefix('importacion')->name('importacion.')->middleware(['auth:sanctum', Permiso::requiere(ImportacionPermiso::Ejecutar)])->group(function (): void {
    Route::get('tipos', [TiposController::class, 'index'])->name('tipos.index');

    Route::get('corridas', [CorridasController::class, 'index'])->name('corridas.index');
    Route::post('corridas', [CorridasController::class, 'store'])->name('corridas.store');
    Route::get('corridas/{corrida}', [CorridasController::class, 'show'])->whereUuid('corrida')->name('corridas.show');
    Route::get('corridas/{corrida}/filas', [CorridasController::class, 'filas'])->whereUuid('corrida')->name('corridas.filas');
    Route::post('corridas/{corrida}/aplicar', [CorridasController::class, 'aplicar'])->whereUuid('corrida')->name('corridas.aplicar');
    Route::get('corridas/{corrida}/rechazos', [CorridasController::class, 'rechazos'])->whereUuid('corrida')->name('corridas.rechazos');

    Route::get('ventas-pendientes', [VentasPendientesController::class, 'index'])->name('ventas-pendientes.index');
    Route::post('ventas-pendientes/{venta}/resolver', [VentasPendientesController::class, 'resolver'])->whereUuid('venta')->name('ventas-pendientes.resolver');

    Route::get('rp', [NumeracionRpController::class, 'show'])->name('rp.show');
    Route::put('rp', [NumeracionRpController::class, 'update'])->name('rp.update');
});
