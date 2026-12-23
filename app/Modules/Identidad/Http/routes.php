<?php

declare(strict_types=1);

use App\Modules\Identidad\Contracts\IdentidadPermiso;
use App\Modules\Identidad\Http\Controllers\ActividadController;
use App\Modules\Identidad\Http\Controllers\AreasController;
use App\Modules\Identidad\Http\Controllers\AutorizacionesController;
use App\Modules\Identidad\Http\Controllers\ContrasenaController;
use App\Modules\Identidad\Http\Controllers\FranjasController;
use App\Modules\Identidad\Http\Controllers\InicioController;
use App\Modules\Identidad\Http\Controllers\MatrizController;
use App\Modules\Identidad\Http\Controllers\MiCuentaController;
use App\Modules\Identidad\Http\Controllers\PersonasController;
use App\Modules\Identidad\Http\Controllers\SesionController;
use App\Modules\Identidad\Http\Middleware\AdministraPersonas;
use App\Modules\Identidad\Http\Middleware\PanelDePermisos;
use App\Shared\Permisos\Permiso;
use Illuminate\Support\Facades\Route;

/*
| Identidad (§5, C.0, C.11). Públicas: sucursales, entrar y recuperar la contraseña.
| Con sesión y sin permiso de la matriz: lo de la propia persona (quién soy, sucursal, Mi cuenta, salir).
| El resto, con su permiso.
*/

Route::prefix('identidad')->name('identidad.')->group(function (): void {
    Route::get('sucursales', [SesionController::class, 'sucursales'])->name('sucursales');
    Route::post('login', [SesionController::class, 'login'])->name('login');
    Route::post('contrasena/olvido', [ContrasenaController::class, 'olvido'])->name('contrasena.olvido');
    Route::post('contrasena/restablecer', [ContrasenaController::class, 'restablecer'])->name('contrasena.restablecer');

    Route::middleware('auth:sanctum')->group(function (): void {
        Route::get('me', [SesionController::class, 'me'])->name('me');
        Route::get('inicio', InicioController::class)->name('inicio');
        Route::post('logout', [SesionController::class, 'logout'])->name('logout');
        Route::put('sucursal', [SesionController::class, 'cambiarSucursal'])->name('sucursal');
        Route::put('mi-cuenta/contrasena', [MiCuentaController::class, 'cambiarContrasena'])->name('mi-cuenta.contrasena');
        Route::post('mi-cuenta/cerrar-otras-sesiones', [MiCuentaController::class, 'cerrarOtrasSesiones'])->name('mi-cuenta.cerrar-otras-sesiones');

        // Panel de permisos (C.11): el casillero de roles o ser administrador de un área (ADR-004 §5), que ve y cambia
        // solo lo de sus áreas. Mirar, también con el de consultar (solo lectura, §5.1).
        Route::get('matriz', [MatrizController::class, 'show'])->middleware(PanelDePermisos::LECTURA)->name('matriz.show');
        Route::middleware(PanelDePermisos::ALIAS)->group(function (): void {
            Route::put('matriz', [MatrizController::class, 'update'])->name('matriz.update');
            Route::post('roles', [MatrizController::class, 'crearRol'])->name('roles.store');
            Route::patch('roles/{rol:uuid}', [MatrizController::class, 'editarRol'])->name('roles.update');
        });
        Route::middleware(Permiso::requiere(IdentidadPermiso::Roles))->group(function (): void {
            Route::delete('roles/{rol:uuid}', [MatrizController::class, 'borrarRol'])->name('roles.destroy');
        });

        // Usuarios (C.11): el casillero de usuarios, el de administrador general o ser administrador de un área.
        // Mirar, también con el de consultar (solo lectura, §5.1).
        Route::middleware(AdministraPersonas::LECTURA)->prefix('usuarios')->name('usuarios.')->group(function (): void {
            Route::get('', [PersonasController::class, 'index'])->name('index');
            Route::get('resumen', [PersonasController::class, 'resumen'])->name('resumen');
            Route::get('opciones', [PersonasController::class, 'opciones'])->name('opciones');
            Route::get('{persona:uuid}', [PersonasController::class, 'show'])->name('show');
        });
        Route::middleware(AdministraPersonas::ALIAS)->prefix('usuarios')->name('usuarios.')->group(function (): void {
            Route::post('', [PersonasController::class, 'store'])->name('store');
            Route::patch('{persona:uuid}', [PersonasController::class, 'update'])->name('update');
            Route::put('{persona:uuid}/roles', [PersonasController::class, 'roles'])->name('roles');
            Route::put('{persona:uuid}/ajustes/{clave}', [PersonasController::class, 'ajustar'])->where('clave', '[a-z0-9_.]+')->name('ajustes.update');
            Route::delete('{persona:uuid}/ajustes/{clave}', [PersonasController::class, 'quitarAjuste'])->where('clave', '[a-z0-9_.]+')->name('ajustes.destroy');
        });

        // Quién puede resolver depende del tipo de cada pedido: lo verifica la Action (y las listas ya filtran).
        Route::prefix('autorizaciones')->name('autorizaciones.')->group(function (): void {
            Route::get('tipos', [AutorizacionesController::class, 'tipos'])->middleware(Permiso::requiere(IdentidadPermiso::Parametros, IdentidadPermiso::Consultar))->name('tipos.index');
            Route::middleware(Permiso::requiere(IdentidadPermiso::Parametros))->group(function (): void {
                Route::put('tipos/{tipo}', [AutorizacionesController::class, 'configurar'])->where('tipo', '[a-z0-9_]+')->name('tipos.update');
            });
            Route::get('pendientes', [AutorizacionesController::class, 'pendientes'])->name('pendientes');
            Route::get('mias', [AutorizacionesController::class, 'mias'])->name('mias');
            Route::get('{autorizacion:uuid}', [AutorizacionesController::class, 'show'])->name('show');
            Route::post('{autorizacion:uuid}/aprobar', [AutorizacionesController::class, 'aprobar'])->name('aprobar');
            Route::post('{autorizacion:uuid}/rechazar', [AutorizacionesController::class, 'rechazar'])->name('rechazar');
        });

        Route::get('franjas', [FranjasController::class, 'index'])->middleware(Permiso::requiere(IdentidadPermiso::Franjas, IdentidadPermiso::Consultar))->name('franjas.index');
        Route::middleware(Permiso::requiere(IdentidadPermiso::Franjas))->group(function (): void {
            Route::put('roles/{rol:uuid}/franja', [FranjasController::class, 'update'])->name('roles.franja');
        });

        Route::middleware(Permiso::requiere(IdentidadPermiso::VerActividad))->group(function (): void {
            Route::get('actividad', [ActividadController::class, 'index'])->name('actividad.index');
            Route::get('actividad/acciones', [ActividadController::class, 'acciones'])->name('actividad.acciones');
            Route::get('actividad/personas', [ActividadController::class, 'personas'])->name('actividad.personas');
            Route::get('actividad/exportar', [ActividadController::class, 'exportar'])->name('actividad.exportar');
        });

        Route::get('areas', [AreasController::class, 'index'])->middleware(Permiso::requiere(IdentidadPermiso::Delegar, IdentidadPermiso::Consultar))->name('areas.index');
        Route::middleware(Permiso::requiere(IdentidadPermiso::Delegar))->group(function (): void {
            Route::put('areas/{area:uuid}/administradores', [AreasController::class, 'administradores'])->name('areas.administradores');
        });
    });
});
