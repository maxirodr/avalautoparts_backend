<?php

declare(strict_types=1);

use App\Modules\Casos\Contracts\CasosPermiso;
use App\Modules\Ordenes\Application\Services\OrdenQueSeAutoriza;
use App\Modules\Ordenes\Contracts\OrdenesPermiso;
use App\Modules\Ordenes\Http\Controllers\ConsultasController;
use App\Modules\Ordenes\Http\Controllers\LogisticaController;
use App\Modules\Ordenes\Http\Controllers\MasDesarmadosController;
use App\Modules\Ordenes\Http\Controllers\MovimientosController;
use App\Modules\Ordenes\Http\Controllers\OrdenesController;
use App\Modules\Ordenes\Http\Controllers\TableroController;
use App\Modules\Stock\Contracts\StockPermiso;
use App\Shared\Permisos\Permiso;
use Illuminate\Support\Facades\Route;

/*
| Ordenes (§6.5, C.5). Todo con sesión y con su permiso de la matriz; lo que queda fuera del alcance de la persona
| (otra ubicación, otro vendedor) responde 404, igual que lo que no existe.
*/

Route::prefix('ordenes')->name('ordenes.')->middleware('auth:sanctum')->group(function (): void {
    Route::post('consultas', [ConsultasController::class, 'crear'])
        ->middleware(Permiso::requiere(OrdenesPermiso::Consultar))->name('consultas.store');
    Route::post('consultas/{consulta}/cerrar', [ConsultasController::class, 'cerrar'])->whereUuid('consulta')
        ->middleware(Permiso::requiere(OrdenesPermiso::Consultar))->name('consultas.cerrar');

    Route::middleware(Permiso::requiere(OrdenesPermiso::Consultar, OrdenesPermiso::ResponderConsulta, OrdenesPermiso::VerTodas))->group(function (): void {
        Route::get('consultas', [ConsultasController::class, 'index'])->name('consultas.index');
        Route::get('consultas/{consulta}', [ConsultasController::class, 'mostrar'])->whereUuid('consulta')->name('consultas.show');
    });
    Route::post('consultas/{consulta}/mensajes', [ConsultasController::class, 'mensaje'])->whereUuid('consulta')
        ->middleware(Permiso::requiere(OrdenesPermiso::Consultar, OrdenesPermiso::ResponderConsulta))->name('consultas.mensajes.store');

    // §10: el buscador confirma la pieza sugerida al ir a verla, desde la consulta (E2-ORD-13).
    Route::post('consultas/{consulta}/confirmar-pieza', [ConsultasController::class, 'confirmarPieza'])->whereUuid('consulta')
        ->middleware(Permiso::requiere(StockPermiso::ConfirmarPieza))->name('consultas.confirmar-pieza');

    Route::get('trabajo-del-dia', [OrdenesController::class, 'trabajoDelDia'])
        ->middleware(Permiso::requiere(OrdenesPermiso::Trabajar, OrdenesPermiso::ResponderConsulta))->name('trabajo');

    // El selector de piezas del vehículo es el mismo para consultar al buscador y para pedir el desarme (C.5): entra
    // quien puede una de las dos cosas, y la respuesta le dice cuál (`puede`).
    Route::get('pedido/opciones', [OrdenesController::class, 'opciones'])
        ->middleware(Permiso::requiere(OrdenesPermiso::Crear, OrdenesPermiso::Consultar))->name('pedido.opciones');
    Route::post('/', [OrdenesController::class, 'pedir'])
        ->middleware(Permiso::requiere(OrdenesPermiso::Crear))->name('store');

    // El pedido de movimiento a las grúas que genera la orden que espera el auto (§6.5, E2-ORD-07).
    Route::get('movimientos', [MovimientosController::class, 'index'])
        ->middleware(Permiso::requiere(OrdenesPermiso::MoverVehiculo, OrdenesPermiso::VerTodas))->name('movimientos.index');
    Route::post('movimientos/{pedido}/tomar', [MovimientosController::class, 'tomar'])->whereUuid('pedido')
        ->middleware(Permiso::requiere(OrdenesPermiso::MoverVehiculo))->name('movimientos.tomar');

    // La lista de los más desarmados (§6.5, E2-ORD-12): la ve quien supervisa y quien organiza los movimientos (§6.1).
    Route::get('mas-desarmados', [MasDesarmadosController::class, 'index'])
        ->middleware(Permiso::requiere(OrdenesPermiso::VerTodas, CasosPermiso::Logistica))->name('mas-desarmados');

    // La pantalla de logística (§6.1, E2-CAS-01): cuánto le queda por desarmar a cada vehículo con sus pedidos a las
    // grúas, y mandarlo al desarme de interior. Compactar desde ahí es de Stock (`stock/compactaciones`).
    Route::get('logistica/vehiculos', [LogisticaController::class, 'vehiculos'])
        ->middleware(Permiso::requiere(CasosPermiso::Logistica, CasosPermiso::MandarDesarmar, OrdenesPermiso::VerTodas))->name('logistica.vehiculos');
    Route::post('logistica/vehiculos/{caso}/desarme-interior', [LogisticaController::class, 'mandarADesarmar'])->whereUuid('caso')
        ->middleware(Permiso::requiere(CasosPermiso::MandarDesarmar))->name('logistica.desarme-interior');

    Route::middleware(Permiso::requiere(OrdenesPermiso::VerPropias, OrdenesPermiso::VerTodas, OrdenesPermiso::Trabajar, OrdenesPermiso::Rechazar))->group(function (): void {
        Route::get('/', [OrdenesController::class, 'index'])->name('index');
    });
    // La ficha también la abre quien tiene que resolver una autorización que espera sobre esa orden (E2-IDE-01).
    Route::get('{orden}', [OrdenesController::class, 'mostrar'])->whereUuid('orden')
        ->middleware(Permiso::requiere(OrdenesPermiso::VerPropias, OrdenesPermiso::VerTodas, OrdenesPermiso::Trabajar, OrdenesPermiso::Rechazar, ...array_values(OrdenQueSeAutoriza::quienAutoriza())))
        ->name('show');

    Route::middleware(Permiso::requiere(OrdenesPermiso::Trabajar))->group(function (): void {
        Route::post('{orden}/tomar', [OrdenesController::class, 'tomar'])->whereUuid('orden')->name('tomar');
        Route::post('{orden}/lista', [OrdenesController::class, 'lista'])->whereUuid('orden')->name('lista');
    });
    // El tablero del supervisor (C.5, E2-ORD-08): pasarle una orden trabada a otra persona.
    Route::middleware(Permiso::requiere(OrdenesPermiso::Reasignar))->group(function (): void {
        Route::get('personas-que-desarman', [TableroController::class, 'personas'])->name('personas');
        Route::post('{orden}/reasignar', [TableroController::class, 'reasignar'])->whereUuid('orden')->name('reasignar');
    });
    Route::post('{orden}/rechazar', [OrdenesController::class, 'rechazar'])->whereUuid('orden')
        ->middleware(Permiso::requiere(OrdenesPermiso::Rechazar))->name('rechazar');
});
