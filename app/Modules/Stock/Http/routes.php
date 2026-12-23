<?php

declare(strict_types=1);

use App\Modules\Stock\Contracts\StockPermiso;
use App\Modules\Stock\Http\Controllers\DepositosController;
use App\Modules\Stock\Http\Controllers\MostradorController;
use App\Modules\Stock\Http\Controllers\PiezasController;
use App\Modules\Stock\Http\Controllers\PiezasSugeridasController;
use App\Shared\Permisos\Permiso;
use Illuminate\Support\Facades\Route;

/*
| Stock (§6.4, C.4). Todo con sesión y con su permiso de la matriz.
*/

Route::prefix('stock')->name('stock.')->middleware('auth:sanctum')->group(function (): void {
    Route::middleware(Permiso::requiere(StockPermiso::Consultar))->group(function (): void {
        Route::get('mostrador', [MostradorController::class, 'buscar'])->name('mostrador.index');
        Route::get('mostrador/opciones', [MostradorController::class, 'opciones'])->name('mostrador.opciones');
    });

    Route::get('piezas/{pieza:uuid}', [PiezasController::class, 'mostrar'])
        ->middleware(Permiso::requiere(StockPermiso::Consultar, StockPermiso::Deposito))
        ->name('piezas.show');

    Route::middleware(Permiso::requiere(StockPermiso::ConfirmarPieza))->group(function (): void {
        Route::get('piezas-sugeridas', [PiezasSugeridasController::class, 'vehiculos'])->name('sugeridas.index');
        Route::get('vehiculos/{caso}/piezas-sugeridas', [PiezasSugeridasController::class, 'delVehiculo'])->whereUuid('caso')->name('sugeridas.show');
        Route::post('piezas/{pieza:uuid}/fotos', [PiezasController::class, 'sumarFoto'])->name('piezas.fotos.store');
        Route::post('vehiculos/{caso}/confirmaciones', [PiezasSugeridasController::class, 'confirmar'])->whereUuid('caso')->name('sugeridas.confirmar');
    });

    Route::get('depositos', [DepositosController::class, 'index'])
        ->middleware(Permiso::requiere(StockPermiso::ConfigurarDeposito, StockPermiso::Deposito))
        ->name('depositos.index');

    Route::middleware(Permiso::requiere(StockPermiso::ConfigurarDeposito))->group(function (): void {
        Route::post('depositos/{ubicacion}/estanterias', [DepositosController::class, 'crearEstanteria'])->whereUuid('ubicacion')->name('estanterias.store');
        Route::put('estanterias/{estanteria:uuid}', [DepositosController::class, 'editarEstanteria'])->name('estanterias.update');
    });
});
