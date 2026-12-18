<?php

declare(strict_types=1);

use App\Modules\Predio\Contracts\PredioPermiso;
use App\Modules\Predio\Http\Controllers\ConfiguracionPredioController;
use App\Modules\Predio\Http\Controllers\OcupacionController;
use App\Shared\Permisos\Permiso;
use Illuminate\Support\Facades\Route;

/*
| Predio (§6.2, C.3). Todo con sesión y con su permiso de la matriz.
*/

Route::prefix('predio')->name('predio.')->middleware('auth:sanctum')->group(function (): void {
    Route::middleware(Permiso::requiere(PredioPermiso::Configurar, PredioPermiso::Planificar))->group(function (): void {
        Route::get('ubicaciones', [ConfiguracionPredioController::class, 'ubicaciones'])->name('ubicaciones.index');
        Route::get('ubicaciones/{ubicacion:uuid}/zonas', [ConfiguracionPredioController::class, 'zonas'])->name('zonas.index');
    });

    Route::middleware(Permiso::requiere(PredioPermiso::Configurar))->group(function (): void {
        Route::post('ubicaciones', [ConfiguracionPredioController::class, 'crearUbicacion'])->name('ubicaciones.store');
        Route::put('ubicaciones/{ubicacion:uuid}', [ConfiguracionPredioController::class, 'editarUbicacion'])->name('ubicaciones.update');
        Route::post('ubicaciones/{ubicacion:uuid}/zonas', [ConfiguracionPredioController::class, 'crearZona'])->name('zonas.store');
        Route::put('zonas/{zona:uuid}', [ConfiguracionPredioController::class, 'editarZona'])->name('zonas.update');
        Route::post('zonas/{zona:uuid}/sectores', [ConfiguracionPredioController::class, 'crearSector'])->name('sectores.store');
        Route::put('sectores/{sector:uuid}', [ConfiguracionPredioController::class, 'editarSector'])->name('sectores.update');
    });

    Route::get('lugares-libres', [OcupacionController::class, 'lugaresLibres'])
        ->middleware(Permiso::requiere(PredioPermiso::Recibir, PredioPermiso::Ubicar, PredioPermiso::CambiarUbicacion, PredioPermiso::Planificar))
        ->name('lugares-libres');
    Route::get('ocupacion', [OcupacionController::class, 'planificacion'])
        ->middleware(Permiso::requiere(PredioPermiso::Planificar))
        ->name('ocupacion');
});
