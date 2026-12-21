<?php

declare(strict_types=1);

use App\Modules\Casos\Contracts\CasosPermiso;
use App\Modules\Casos08\Contracts\Casos08Permiso;
use App\Modules\Casos08\Http\Controllers\Casos08Controller;
use App\Shared\Permisos\Permiso;
use Illuminate\Support\Facades\Route;

/*
| El circuito del 08 (§6.11). Lo lleva administración; que vuelva a la baja lo decide quien tenga ese permiso.
*/

Route::prefix('casos08')->name('casos08.')->middleware('auth:sanctum')->group(function (): void {
    // Tiene importes: también lo mira quien ve los costos de los casos.
    Route::middleware(Permiso::requiere(Casos08Permiso::Gestionar, Casos08Permiso::DecidirDesarme, CasosPermiso::VerCostos))->group(function (): void {
        Route::get('/', [Casos08Controller::class, 'index'])->name('index');
        Route::get('resumen', [Casos08Controller::class, 'resumen'])->name('resumen');
        Route::get('{caso}', [Casos08Controller::class, 'show'])->whereUuid('caso')->name('show');
    });

    Route::middleware(Permiso::requiere(Casos08Permiso::Gestionar))->group(function (): void {
        Route::put('{caso}/datos', [Casos08Controller::class, 'guardarDatos'])->whereUuid('caso')->name('guardar-datos');
        Route::post('{caso}/compras', [Casos08Controller::class, 'registrarCompra'])->whereUuid('caso')->name('registrar-compra');
        Route::post('{caso}/venta', [Casos08Controller::class, 'registrarVenta'])->whereUuid('caso')->name('registrar-venta');
        Route::post('{caso}/transferencias', [Casos08Controller::class, 'transferir'])->whereUuid('caso')->name('transferir');
        Route::post('{caso}/tramites/{tramite}', [Casos08Controller::class, 'completarTramite'])->whereUuid(['caso', 'tramite'])->name('completar-tramite');
        Route::post('{caso}/exencion/pasos', [Casos08Controller::class, 'registrarPasoDeExencion'])->whereUuid('caso')->name('registrar-paso-de-exencion');
        Route::put('{caso}/exencion/cuotas', [Casos08Controller::class, 'controlarExencion'])->whereUuid('caso')->name('controlar-exencion');
        Route::post('{caso}/tenencias', [Casos08Controller::class, 'abrirTenencia'])->whereUuid('caso')->name('abrir-tenencia');
        Route::post('{caso}/tenencias/{tenencia}/salida', [Casos08Controller::class, 'cerrarTenencia'])->whereUuid(['caso', 'tenencia'])->name('cerrar-tenencia');
        Route::post('{caso}/tenencias/{tenencia}/seguros', [Casos08Controller::class, 'registrarSeguro'])->whereUuid(['caso', 'tenencia'])->name('registrar-seguro');
        Route::post('{caso}/cuotas', [Casos08Controller::class, 'registrarCuota'])->whereUuid('caso')->name('registrar-cuota');
        Route::post('{caso}/cuotas/{cuota}/pago', [Casos08Controller::class, 'pagarCuota'])->whereUuid(['caso', 'cuota'])->name('pagar-cuota');
        Route::post('{caso}/multas', [Casos08Controller::class, 'registrarMulta'])->whereUuid('caso')->name('registrar-multa');
        Route::post('{caso}/denuncia', [Casos08Controller::class, 'registrarDenuncia'])->whereUuid('caso')->name('registrar-denuncia');
        Route::put('{caso}/denuncia-requerida', [Casos08Controller::class, 'pedirDenuncia'])->whereUuid('caso')->name('pedir-denuncia');
    });

    Route::post('{caso}/vuelve-a-la-baja', [Casos08Controller::class, 'volverALaBaja'])->whereUuid('caso')
        ->middleware(Permiso::requiere(Casos08Permiso::DecidirDesarme))->name('vuelve-a-la-baja');
});
