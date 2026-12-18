<?php

declare(strict_types=1);

use App\Modules\Stock\Contracts\StockPermiso;
use App\Modules\Stock\Http\Controllers\DepositosController;
use App\Shared\Permisos\Permiso;
use Illuminate\Support\Facades\Route;

/*
| Stock (§6.4, C.4). Todo con sesión y con su permiso de la matriz.
*/

Route::prefix('stock')->name('stock.')->middleware('auth:sanctum')->group(function (): void {
    Route::get('depositos', [DepositosController::class, 'index'])
        ->middleware(Permiso::requiere(StockPermiso::ConfigurarDeposito, StockPermiso::Deposito))
        ->name('depositos.index');

    Route::middleware(Permiso::requiere(StockPermiso::ConfigurarDeposito))->group(function (): void {
        Route::post('depositos/{ubicacion}/estanterias', [DepositosController::class, 'crearEstanteria'])->whereUuid('ubicacion')->name('estanterias.store');
        Route::put('estanterias/{estanteria:uuid}', [DepositosController::class, 'editarEstanteria'])->name('estanterias.update');
    });
});
