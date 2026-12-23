<?php

declare(strict_types=1);

use App\Modules\Casos\Contracts\CasosPermiso;
use App\Modules\Predio\Contracts\PredioPermiso;
use App\Modules\Predio\Http\Controllers\ConfiguracionPredioController;
use App\Modules\Predio\Http\Controllers\OcupacionController;
use App\Modules\Predio\Http\Controllers\RecepcionController;
use App\Shared\Permisos\Permiso;
use Illuminate\Support\Facades\Route;

/*
| Predio (§6.2, C.3). Todo con sesión y con su permiso de la matriz.
*/

Route::prefix('predio')->name('predio.')->middleware('auth:sanctum')->group(function (): void {
    // Elegir un lugar no es configurarlo (DN-48, §6.1 y §6.2): la lista la lee quien registra o mira un traslado y
    // quien recibe o mueve vehículos; crearlos y cambiarlos, solo quien configura.
    Route::get('ubicaciones', [ConfiguracionPredioController::class, 'ubicaciones'])->name('ubicaciones.index')->middleware(Permiso::requiere(
        PredioPermiso::Configurar, PredioPermiso::Planificar, PredioPermiso::Consultar, PredioPermiso::Recibir, PredioPermiso::CambiarUbicacion,
        CasosPermiso::Trasladar, CasosPermiso::Logistica, ...CasosPermiso::queAbrenLaFicha(),
    ));
    Route::middleware(Permiso::requiere(PredioPermiso::Configurar, PredioPermiso::Planificar, PredioPermiso::Consultar))->group(function (): void {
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

    // Celular: lo que reenvía la cola sin señal lleva el uuid generado en el celular y no se duplica (ADR-006).
    Route::get('vehiculos', [RecepcionController::class, 'buscar'])
        ->middleware(Permiso::requiere(PredioPermiso::Recibir, PredioPermiso::CambiarUbicacion, PredioPermiso::Planificar, PredioPermiso::Consultar))
        ->name('vehiculos.index');
    Route::get('vehiculos-esperados', [RecepcionController::class, 'esperados'])
        ->middleware(Permiso::requiere(PredioPermiso::Recibir, PredioPermiso::Consultar))
        ->name('vehiculos.esperados');
    Route::get('recepciones', [RecepcionController::class, 'delDia'])
        ->middleware(Permiso::requiere(CasosPermiso::Crear, PredioPermiso::Planificar, PredioPermiso::Consultar))
        ->name('recepciones.index');
    Route::post('recepciones', [RecepcionController::class, 'recibir'])
        ->middleware([Permiso::requiere(PredioPermiso::Recibir), Permiso::requiere(PredioPermiso::Ubicar)])
        ->name('recepciones.store');
    Route::post('recepciones/{recepcion:uuid}/fotos', [RecepcionController::class, 'sumarFoto'])
        ->middleware(Permiso::requiere(PredioPermiso::Recibir))
        ->name('recepciones.fotos.store');
    Route::post('vehiculos-por-identificar', [RecepcionController::class, 'recibirPorIdentificar'])
        ->middleware([Permiso::requiere(PredioPermiso::Recibir), Permiso::requiere(PredioPermiso::Ubicar)])
        ->name('vehiculos.por-identificar');
    Route::get('vehiculos/{caso}/piezas', [RecepcionController::class, 'piezasEsperadas'])
        ->whereUuid('caso')
        ->middleware(Permiso::requiere(PredioPermiso::Recibir, PredioPermiso::Consultar))
        ->name('vehiculos.piezas');
    Route::post('vehiculos/{caso}/ubicacion', [RecepcionController::class, 'cambiarUbicacion'])
        ->whereUuid('caso')
        ->middleware(Permiso::requiere(PredioPermiso::CambiarUbicacion))
        ->name('vehiculos.ubicacion');

    Route::get('lugares-libres', [OcupacionController::class, 'lugaresLibres'])
        ->middleware(Permiso::requiere(PredioPermiso::Recibir, PredioPermiso::Ubicar, PredioPermiso::CambiarUbicacion, PredioPermiso::Planificar, PredioPermiso::Consultar))
        ->name('lugares-libres');
    Route::get('ocupacion', [OcupacionController::class, 'planificacion'])
        ->middleware(Permiso::requiere(PredioPermiso::Planificar, PredioPermiso::Consultar))
        ->name('ocupacion');
    Route::get('sectores/{sector:uuid}/vehiculos', [OcupacionController::class, 'vehiculosDelSector'])
        ->middleware(Permiso::requiere(PredioPermiso::Planificar, PredioPermiso::Consultar))
        ->name('sectores.vehiculos');
});
