<?php

declare(strict_types=1);

use App\Modules\Casos\Contracts\CasosPermiso;
use App\Modules\Tramites\Contracts\TramitesPermiso;
use App\Modules\Tramites\Http\Controllers\CatalogoController;
use App\Modules\Tramites\Http\Controllers\ObleasController;
use App\Modules\Tramites\Http\Controllers\PiezasQueSePidenController;
use App\Modules\Tramites\Http\Controllers\PlanillasEnteController;
use App\Modules\Tramites\Http\Controllers\SeguimientoController;
use App\Modules\Tramites\Http\Controllers\TramitesController;
use App\Shared\Permisos\Permiso;
use Illuminate\Support\Facades\Route;

/*
| Trámite de baja y obleas (§6.3, C.2). Todo con sesión y con su permiso de la matriz.
*/

Route::prefix('tramites')->name('tramites.')->middleware('auth:sanctum')->group(function (): void {
    // El perfil de solo lectura ve todo (seguridad.md §2): entra a cada consulta con su casillero de lectura.
    // Supervisión sigue el trabajo (sdr §5.1, H-SUP-08) con el suyo, sin las compras de obleas (dudas.md DN-49).
    $soloMira = TramitesPermiso::Consultar;
    $sigue = TramitesPermiso::Seguir;

    // En el alta del caso se eligen las piezas que se esperan del vehículo (§6.1).
    Route::get('piezas-que-se-piden', PiezasQueSePidenController::class)->name('piezas-que-se-piden')
        ->middleware(Permiso::requiere(CasosPermiso::Crear, CasosPermiso::Editar, TramitesPermiso::Gestionar, $soloMira));

    // Supervisión mira en qué paso va cada baja; administración la trabaja.
    Route::middleware(Permiso::requiere(TramitesPermiso::Gestionar, TramitesPermiso::Finalizar, TramitesPermiso::Importar, $sigue, $soloMira))->group(function (): void {
        Route::get('casos/{caso}', [TramitesController::class, 'delCaso'])->whereUuid('caso')->name('del-caso');
        Route::get('bandeja', [SeguimientoController::class, 'bandeja'])->name('bandeja');
        Route::get('bandeja/totales', [SeguimientoController::class, 'totales'])->name('bandeja.totales');
        Route::get('por-definir', [SeguimientoController::class, 'porDefinir'])->name('por-definir');
        Route::get('reenvios', [SeguimientoController::class, 'reenvios'])->name('reenvios');
        Route::get('{tramite:uuid}', [TramitesController::class, 'show'])->whereUuid('tramite')->name('show');
    });

    Route::get('{tramite:uuid}/piezas-posibles', [TramitesController::class, 'piezasPosibles'])->whereUuid('tramite')->name('piezas-posibles')
        ->middleware(Permiso::requiere(TramitesPermiso::Gestionar, $soloMira));

    Route::middleware(Permiso::requiere(TramitesPermiso::Gestionar))->group(function (): void {
        Route::put('{tramite}/piezas', [TramitesController::class, 'guardarLista'])->whereUuid('tramite')->name('piezas.update');
        Route::put('{tramite}/circuito', [TramitesController::class, 'cambiarCircuito'])->whereUuid('tramite')->name('circuito.update');
        Route::post('{tramite}/documentacion-en-bahia', [TramitesController::class, 'documentacionEnBahia'])->whereUuid('tramite')->name('documentacion');
        Route::post('{tramite}/congelar-lista', [TramitesController::class, 'congelarLista'])->whereUuid('tramite')->name('congelar');
        Route::post('{tramite}/enviar', [TramitesController::class, 'enviar'])->whereUuid('tramite')->name('enviar');
        Route::post('{tramite}/anexo-ingeniero', [TramitesController::class, 'emitirAnexo'])->whereUuid('tramite')->name('anexo-ingeniero');
        Route::post('{tramite}/reenviar', [TramitesController::class, 'reenviar'])->whereUuid('tramite')->name('reenviar');
        Route::post('{tramite}/reenviado-por-fuera', [TramitesController::class, 'reenviadoPorFuera'])->whereUuid('tramite')->name('reenviado-por-fuera');
        Route::put('{tramite}/correo-registro', [TramitesController::class, 'correoDelRegistro'])->whereUuid('tramite')->name('correo-registro');
        Route::put('{tramite}/fecha-fin', [TramitesController::class, 'fechaFin'])->whereUuid('tramite')->name('fecha-fin');
        Route::post('por-definir/{caso}', [TramitesController::class, 'elegirTipoDeBaja'])->whereUuid('caso')->name('por-definir.elegir');
        Route::post('fechas-fin', [SeguimientoController::class, 'listadoDelDia'])->name('fechas-fin');
        Route::post('{tramite}/rehacer', [TramitesController::class, 'rehacer'])->whereUuid('tramite')->name('rehacer');
    });

    Route::middleware(Permiso::requiere(TramitesPermiso::Finalizar))->group(function (): void {
        Route::post('{tramite}/finalizar', [TramitesController::class, 'finalizar'])->whereUuid('tramite')->name('finalizar');
        Route::post('{tramite}/rechazar', [TramitesController::class, 'rechazar'])->whereUuid('tramite')->name('rechazar');
    });

    // El stock de obleas: supervisión lo mira. No hay, a propósito, una ruta para reasignar ni duplicar una oblea.
    Route::prefix('obleas')->name('obleas.')->group(function () use ($soloMira, $sigue): void {
        Route::get('para-pegar', [ObleasController::class, 'paraPegar'])->name('para-pegar')
            ->middleware(Permiso::requiere(TramitesPermiso::Gestionar, TramitesPermiso::Obleas, 'stock.pegar_oblea', $soloMira));

        Route::middleware(Permiso::requiere(TramitesPermiso::Obleas, $sigue, $soloMira))->group(function (): void {
            Route::get('/', [ObleasController::class, 'index'])->name('index');
            Route::get('resumen', [ObleasController::class, 'resumen'])->name('resumen');
        });
        // Las compras son la parte económica: las ve quien lleva el stock (sdr §5.1, «lo de Compras lo ve Compras»).
        Route::get('compras', [ObleasController::class, 'compras'])->name('compras.index')
            ->middleware(Permiso::requiere(TramitesPermiso::Obleas, $soloMira));

        Route::middleware(Permiso::requiere(TramitesPermiso::Obleas))->group(function (): void {
            Route::post('compras', [ObleasController::class, 'comprar'])->name('compras.store');
            Route::post('compras/{compra}/llegadas', [ObleasController::class, 'llegaron'])->whereUuid('compra')->name('compras.llegadas');
            Route::post('{oblea}/perdida', [ObleasController::class, 'perdida'])->whereUuid('oblea')->name('perdida');
            Route::post('{oblea}/denuncia', [ObleasController::class, 'denunciar'])->whereUuid('oblea')->name('denuncia');
        });
    });

    Route::get('catalogo', [CatalogoController::class, 'index'])->name('catalogo.index')
        ->middleware(Permiso::requiere(TramitesPermiso::Catalogo, $soloMira));
    Route::put('catalogo/pedidas', [CatalogoController::class, 'pedidas'])->name('catalogo.pedidas')
        ->middleware(Permiso::requiere(TramitesPermiso::Catalogo));

    Route::post('pedidos-urgentes', [SeguimientoController::class, 'pedirUrgente'])->name('pedidos-urgentes.store')
        ->middleware(Permiso::requiere(TramitesPermiso::PedirUrgente));

    // La planilla se lista y se imprime también desde el depósito, que es quien pega las obleas (§6.3).
    Route::get('{tramite:uuid}/planillas', [PlanillasEnteController::class, 'index'])->whereUuid('tramite')->name('planillas.index')
        ->middleware(Permiso::requiere(TramitesPermiso::Gestionar, TramitesPermiso::Importar, 'stock.pegar_oblea', $sigue, $soloMira));

    Route::get('planillas/{planilla:uuid}', [PlanillasEnteController::class, 'show'])->whereUuid('planilla')->name('planillas.show')
        ->middleware(Permiso::requiere(TramitesPermiso::Importar, $soloMira));

    Route::middleware(Permiso::requiere(TramitesPermiso::Importar))->group(function (): void {
        Route::post('{tramite}/planillas', [PlanillasEnteController::class, 'store'])->whereUuid('tramite')->name('planillas.store');
        Route::put('planillas/{planilla}/renglones', [PlanillasEnteController::class, 'resolver'])->whereUuid('planilla')->name('planillas.renglones');
        Route::post('planillas/{planilla}/cargar', [PlanillasEnteController::class, 'cargar'])->whereUuid('planilla')->name('planillas.cargar');
    });
});
