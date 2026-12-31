<?php

declare(strict_types=1);

use App\Modules\Predio\Contracts\PredioPermiso;
use App\Modules\Stock\Contracts\StockPermiso;
use App\Modules\Stock\Http\Controllers\AltaDePiezaController;
use App\Modules\Stock\Http\Controllers\CompactacionController;
use App\Modules\Stock\Http\Controllers\DepositoController;
use App\Modules\Stock\Http\Controllers\DepositosController;
use App\Modules\Stock\Http\Controllers\EquivalenciasController;
use App\Modules\Stock\Http\Controllers\FaltantesController;
use App\Modules\Stock\Http\Controllers\MostradorController;
use App\Modules\Stock\Http\Controllers\PiezasController;
use App\Modules\Stock\Http\Controllers\PiezasSugeridasController;
use App\Modules\Stock\Http\Controllers\RemitosController;
use App\Modules\Stock\Http\Controllers\VehiculoPartidoController;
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

    // Mirarlas también con el de lectura (Solo lectura, §5.1); confirmarlas y sumarles fotos, solo con el de confirmar.
    Route::middleware(Permiso::requiere(StockPermiso::ConfirmarPieza, StockPermiso::ConsultarTodo))->group(function (): void {
        Route::get('piezas-sugeridas', [PiezasSugeridasController::class, 'vehiculos'])->name('sugeridas.index');
        Route::get('vehiculos/{caso}/piezas-sugeridas', [PiezasSugeridasController::class, 'delVehiculo'])->whereUuid('caso')->name('sugeridas.show');
    });
    // Las fotos se suman al confirmarla o al stockearla en el depósito (§6.4).
    Route::post('piezas/{pieza:uuid}/fotos', [PiezasController::class, 'sumarFoto'])
        ->middleware(Permiso::requiere(StockPermiso::ConfirmarPieza, StockPermiso::Deposito))->name('piezas.fotos.store');

    Route::middleware(Permiso::requiere(StockPermiso::ConfirmarPieza))->group(function (): void {
        Route::post('vehiculos/{caso}/confirmaciones', [PiezasSugeridasController::class, 'confirmar'])->whereUuid('caso')->name('sugeridas.confirmar');
    });

    Route::get('depositos', [DepositosController::class, 'index'])
        ->middleware(Permiso::requiere(StockPermiso::ConfigurarDeposito, StockPermiso::Deposito, StockPermiso::PegarOblea, StockPermiso::ResolverFaltante, StockPermiso::ConsultarTodo))
        ->name('depositos.index');

    Route::middleware(Permiso::requiere(StockPermiso::ConfigurarDeposito))->group(function (): void {
        Route::post('depositos/{ubicacion}/estanterias', [DepositosController::class, 'crearEstanteria'])->whereUuid('ubicacion')->name('estanterias.store');
        Route::put('estanterias/{estanteria:uuid}', [DepositosController::class, 'editarEstanteria'])->name('estanterias.update');
    });
    // El depósito (§6.4, C.4 *Depósito*): recibir, pegar la oblea y ubicar. Mirar, también con el de lectura.
    Route::prefix('deposito')->name('deposito.')->group(function (): void {
        Route::middleware(Permiso::requiere(StockPermiso::Deposito, StockPermiso::PegarOblea, StockPermiso::ConsultarTodo))->group(function (): void {
            Route::get('sueltas', [DepositoController::class, 'sueltas'])->name('sueltas');
            Route::get('lote', [DepositoController::class, 'lote'])->name('lote');
            Route::get('{deposito}/por-ubicar', [DepositoController::class, 'porUbicar'])->whereUuid('deposito')->name('por-ubicar');
        });
        Route::post('{deposito}/recepciones', [DepositoController::class, 'recibir'])->whereUuid('deposito')
            ->middleware(Permiso::requiere(StockPermiso::Deposito))->name('recepciones.store');
        // El alta de una pieza con o sin documentación, desde la misma pantalla (§6.4, E2-STK-02).
        Route::middleware(Permiso::requiere(StockPermiso::Deposito))->group(function (): void {
            Route::get('alta/opciones', [AltaDePiezaController::class, 'opciones'])->name('alta.opciones');
            Route::post('{deposito}/piezas', [AltaDePiezaController::class, 'store'])->whereUuid('deposito')->name('piezas.store');
        });
    });
    Route::middleware(Permiso::requiere(StockPermiso::PegarOblea))->group(function (): void {
        Route::post('piezas/{pieza:uuid}/oblea', [DepositoController::class, 'pegar'])->name('piezas.oblea.store');
        // Las políticas de oblea (§6.3): perdida, o pegada en otra pieza. No hay ruta para pasarla a otra pieza.
        Route::post('piezas/{pieza:uuid}/oblea/perdida', [DepositoController::class, 'obleaPerdida'])->name('piezas.oblea.perdida');
        Route::post('piezas/{pieza:uuid}/oblea/correccion', [DepositoController::class, 'obleaCorregida'])->name('piezas.oblea.correccion');
    });
    Route::post('piezas/{pieza:uuid}/ubicacion', [DepositoController::class, 'ubicar'])
        ->middleware(Permiso::requiere(StockPermiso::Deposito))->name('piezas.ubicacion.store');

    // El vehículo partido en chasis y cabina (§6.4, H-LOG-07): las piezas en sus tres grupos, partirlo y ubicar cada parte.
    Route::get('vehiculos/{caso}/piezas', [VehiculoPartidoController::class, 'piezas'])->whereUuid('caso')
        ->middleware(Permiso::requiere(StockPermiso::Consultar, StockPermiso::Deposito, StockPermiso::ConsultarTodo))->name('vehiculos.piezas');
    Route::get('estructuras', [VehiculoPartidoController::class, 'estructuras'])
        ->middleware(Permiso::requiere(StockPermiso::Deposito, StockPermiso::ConsultarTodo))->name('estructuras.index');
    Route::middleware(Permiso::requiere(StockPermiso::Deposito))->group(function (): void {
        Route::post('vehiculos/{caso}/particion', [VehiculoPartidoController::class, 'partir'])->whereUuid('caso')->name('vehiculos.particion');
        Route::post('estructuras/{estructura:uuid}/ubicacion', [VehiculoPartidoController::class, 'ubicar'])->name('estructuras.ubicacion');
        Route::put('piezas/{pieza:uuid}/grupo', [VehiculoPartidoController::class, 'cambiarGrupo'])->name('piezas.grupo');
    });

    // La compactación (§6.4, C.4, E2-STK-05): candidatos con su detalle, marcar «listo para compactar» y el retiro.
    Route::prefix('compactaciones')->name('compactaciones.')->group(function (): void {
        Route::middleware(Permiso::requiere(StockPermiso::Compactar, StockPermiso::AutorizarCompactacion))->group(function (): void {
            Route::get('candidatos', [CompactacionController::class, 'candidatos'])->name('candidatos');
            Route::get('vehiculos/{caso}', [CompactacionController::class, 'show'])->whereUuid('caso')->name('vehiculos.show');
        });
        // Lo marcado lo ve también quien se lo lleva: sigue ocupando su lugar hasta que registra el retiro.
        Route::get('/', [CompactacionController::class, 'index'])
            ->middleware(Permiso::requiere(StockPermiso::Compactar, StockPermiso::AutorizarCompactacion, PredioPermiso::CambiarUbicacion))->name('index');
        Route::post('vehiculos/{caso}', [CompactacionController::class, 'marcar'])->whereUuid('caso')
            ->middleware(Permiso::requiere(StockPermiso::Compactar))->name('vehiculos.marcar');
        Route::post('{compactacion:uuid}/retiro', [CompactacionController::class, 'retirar'])->whereUuid('compactacion')
            ->middleware(Permiso::requiere(PredioPermiso::CambiarUbicacion, StockPermiso::Compactar))->name('retiro');
    });

    // El movimiento entre sucursales con su remito interno (§6.4, C.4): lo arma y despacha quien mueve; en destino, quien recibe.
    Route::prefix('remitos')->name('remitos.')->group(function (): void {
        Route::middleware(Permiso::requiere(StockPermiso::Mover, StockPermiso::RecibirMovimiento, StockPermiso::ConsultarTodo))->group(function (): void {
            Route::get('/', [RemitosController::class, 'index'])->name('index');
            Route::get('opciones', [RemitosController::class, 'opciones'])->name('opciones');
            Route::get('{remito:uuid}', [RemitosController::class, 'show'])->whereUuid('remito')->name('show');
        });
        Route::middleware(Permiso::requiere(StockPermiso::Mover))->group(function (): void {
            Route::get('piezas-para-mover', [RemitosController::class, 'piezasParaMover'])->name('piezas-para-mover');
            Route::post('/', [RemitosController::class, 'store'])->name('store');
            Route::put('{remito:uuid}/piezas', [RemitosController::class, 'cambiarPiezas'])->name('piezas.update');
            Route::delete('{remito:uuid}', [RemitosController::class, 'descartar'])->name('destroy');
            Route::post('{remito:uuid}/despacho', [RemitosController::class, 'despachar'])->name('despacho');
        });
        Route::post('{remito:uuid}/recepcion', [RemitosController::class, 'recibir'])
            ->middleware(Permiso::requiere(StockPermiso::RecibirMovimiento))->name('recepcion');
    });

    // El control de faltantes (§6.4, C.4): lo registra quien lo encuentra; lo mira y lo resuelve supervisión.
    Route::prefix('faltantes')->name('faltantes.')->group(function (): void {
        Route::middleware(Permiso::requiere(StockPermiso::ResolverFaltante, StockPermiso::ConsultarTodo))->group(function (): void {
            Route::get('/', [FaltantesController::class, 'index'])->name('index');
            Route::get('resumen', [FaltantesController::class, 'resumen'])->name('resumen');
        });
        Route::post('/', [FaltantesController::class, 'store'])
            ->middleware(Permiso::requiere(StockPermiso::RegistrarFaltante))->name('store');
        Route::post('{faltante:uuid}/resolucion', [FaltantesController::class, 'resolver'])
            ->middleware(Permiso::requiere(StockPermiso::ResolverFaltante))->name('resolucion');
    });

    // Códigos de equivalencia entre modelos (§6.5, E2-ORD-06): los arma el cliente y quedan a la vista del mostrador.
    Route::get('mostrador/equivalentes', [EquivalenciasController::class, 'delMostrador'])
        ->middleware(Permiso::requiere(StockPermiso::Consultar))->name('mostrador.equivalentes');
    Route::prefix('equivalencias')->name('equivalencias.')->group(function (): void {
        Route::middleware(Permiso::requiere(StockPermiso::Consultar, StockPermiso::ConsultarTodo, StockPermiso::Equivalencias))->group(function (): void {
            Route::get('/', [EquivalenciasController::class, 'index'])->name('index');
            Route::get('opciones', [EquivalenciasController::class, 'opciones'])->name('opciones');
        });
        Route::middleware(Permiso::requiere(StockPermiso::Equivalencias))->group(function (): void {
            Route::post('/', [EquivalenciasController::class, 'store'])->name('store');
            Route::put('{equivalencia:uuid}', [EquivalenciasController::class, 'update'])->name('update');
            Route::delete('{equivalencia:uuid}', [EquivalenciasController::class, 'destroy'])->name('destroy');
        });
    });
});
