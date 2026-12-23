<?php

declare(strict_types=1);

use App\Modules\Avisos\Contracts\AvisosPermiso;
use App\Modules\Avisos\Http\Controllers\AvisosDeCompaniaController;
use App\Modules\Avisos\Http\Controllers\MisAvisosController;
use App\Modules\Avisos\Http\Controllers\PlantillasController;
use App\Modules\Avisos\Http\Controllers\PreferenciaCorreoController;
use App\Modules\Avisos\Http\Controllers\SuscripcionesController;
use App\Modules\Avisos\Http\Middleware\EligeDestinatarios;
use App\Modules\Casos\Contracts\CasosPermiso;
use App\Modules\Identidad\Contracts\IdentidadPermiso;
use App\Shared\Permisos\Permiso;
use Illuminate\Support\Facades\Route;

/*
| Avisos (§4, §6.1). Con sesión y sin permiso de la matriz: la bandeja propia y el correo propio (Mi cuenta).
| El resto, con su permiso.
*/

Route::prefix('avisos')->name('avisos.')->middleware('auth:sanctum')->group(function (): void {
    Route::get('/', [MisAvisosController::class, 'index'])->name('index');
    Route::get('resumen', [MisAvisosController::class, 'resumen'])->name('resumen');
    Route::post('leidos', [MisAvisosController::class, 'leerTodos'])->name('leer-todos');
    Route::post('{aviso}/leido', [MisAvisosController::class, 'leer'])->whereUuid('aviso')->name('leer');
    Route::get('mi-correo', [PreferenciaCorreoController::class, 'mia'])->name('mi-correo.show');
    Route::put('mi-correo', [PreferenciaCorreoController::class, 'cambiarMia'])->name('mi-correo.update');

    // Mirar la configuración, también con el de consultar (solo lectura, §5.1).
    Route::get('preferencias', [PreferenciaCorreoController::class, 'index'])->middleware(Permiso::requiere(AvisosPermiso::Configurar, AvisosPermiso::Consultar))->name('preferencias.index');
    Route::middleware(Permiso::requiere(AvisosPermiso::Configurar))->group(function (): void {
        Route::put('preferencias/{user:uuid}', [PreferenciaCorreoController::class, 'cambiar'])->name('preferencias.update');
    });

    // "A quienes ustedes elijan" (§5.2): cada tipo de aviso declara qué permiso lo configura (QuienEligeDestinatarios).
    Route::get('suscripciones/{tipo}', [SuscripcionesController::class, 'show'])->where('tipo', '[a-z0-9_]+')
        ->middleware(EligeDestinatarios::LECTURA)->name('suscripciones.show');
    Route::get('suscripciones/{tipo}/opciones', [SuscripcionesController::class, 'opciones'])->where('tipo', '[a-z0-9_]+')
        ->middleware(EligeDestinatarios::LECTURA)->name('suscripciones.opciones');
    Route::put('suscripciones/{tipo}', [SuscripcionesController::class, 'update'])->where('tipo', '[a-z0-9_]+')
        ->middleware(EligeDestinatarios::ALIAS)->name('suscripciones.update');

    Route::get('plantillas', [PlantillasController::class, 'index'])->middleware(Permiso::requiere(IdentidadPermiso::Parametros, AvisosPermiso::Consultar))->name('plantillas.index');
    Route::middleware(Permiso::requiere(IdentidadPermiso::Parametros))->group(function (): void {
        Route::put('plantillas/{plantilla:uuid}', [PlantillasController::class, 'update'])->name('plantillas.update');
    });

    Route::middleware(Permiso::requiere(CasosPermiso::Companias, AvisosPermiso::Consultar))->group(function (): void {
        Route::get('companias/{compania}/tramitadores', [AvisosDeCompaniaController::class, 'show'])->whereNumber('compania')->name('companias.show');
        Route::get('companias/{compania}/envios', [AvisosDeCompaniaController::class, 'envios'])->whereNumber('compania')->name('companias.envios');
    });
    Route::middleware(Permiso::requiere(CasosPermiso::Companias))->group(function (): void {
        Route::put('companias/{compania}/tramitadores', [AvisosDeCompaniaController::class, 'update'])->whereNumber('compania')->name('companias.update');
    });
});
