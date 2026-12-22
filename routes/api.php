<?php

declare(strict_types=1);

use App\Shared\Http\Controllers\ArchivosController;
use App\Shared\Http\Controllers\BorradoresController;
use App\Shared\Http\Controllers\EtiquetasEstadoController;
use App\Shared\Http\Controllers\ParametrosController;
use App\Shared\Permisos\Permiso;
use Illuminate\Support\Facades\Route;

/*
| Rutas globales de la API (prefijo /api/v1, grupo "api" con throttle).
| Las rutas de negocio viven en cada módulo: app/Modules/{Modulo}/Http/routes.php,
| que ModuleServiceProvider carga con el mismo prefijo y middleware.
| Acá solo lo del shared kernel: parámetros, palabras de los estados y borradores.
*/

Route::middleware('auth:sanctum')->group(function (): void {
    // Mirar los valores y las palabras, también con el de consultar (solo lectura, §5.1).
    Route::middleware(Permiso::requiere('parametros.editar', 'identidad.consultar'))->group(function (): void {
        Route::get('parametros', [ParametrosController::class, 'index'])->name('parametros.index');
        Route::get('etiquetas-estado', [EtiquetasEstadoController::class, 'index'])->name('etiquetas-estado.index');
    });

    Route::middleware(Permiso::requiere('parametros.editar'))->group(function (): void {
        Route::put('parametros/{clave}', [ParametrosController::class, 'update'])
            ->where('clave', '[a-z0-9_.]+')->name('parametros.update');
        Route::put('etiquetas-estado/{etiqueta}', [EtiquetasEstadoController::class, 'update'])
            ->whereNumber('etiqueta')->name('etiquetas-estado.update');
    });

    // Cada archivo lo autoriza el módulo dueño, con su permiso (ADR-007 §2): no hay un permiso único para todos.
    Route::get('archivos/{archivo}', [ArchivosController::class, 'show'])->whereUuid('archivo')->name('archivos.show');
    Route::get('archivos/{archivo}/thumb', [ArchivosController::class, 'thumb'])->whereUuid('archivo')->name('archivos.thumb');

    // Los borradores son de cada persona: con sesión alcanza, nunca se ven los de otro.
    Route::get('borradores', [BorradoresController::class, 'index'])->name('borradores.index');
    Route::get('borradores/{tipo}/{clave}', [BorradoresController::class, 'show'])->where(BorradoresController::PATRONES)->name('borradores.show');
    Route::put('borradores/{tipo}/{clave}', [BorradoresController::class, 'update'])->where(BorradoresController::PATRONES)->name('borradores.update');
    Route::delete('borradores/{tipo}/{clave}', [BorradoresController::class, 'destroy'])->where(BorradoresController::PATRONES)->name('borradores.destroy');
});
