<?php

declare(strict_types=1);

use App\Modules\Identidad\Contracts\IdentidadPermiso;
use App\Modules\Identidad\Http\Controllers\ContrasenaController;
use App\Modules\Identidad\Http\Controllers\MatrizController;
use App\Modules\Identidad\Http\Controllers\MiCuentaController;
use App\Modules\Identidad\Http\Controllers\SesionController;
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
        Route::post('logout', [SesionController::class, 'logout'])->name('logout');
        Route::put('sucursal', [SesionController::class, 'cambiarSucursal'])->name('sucursal');
        Route::put('mi-cuenta/contrasena', [MiCuentaController::class, 'cambiarContrasena'])->name('mi-cuenta.contrasena');
        Route::post('mi-cuenta/cerrar-otras-sesiones', [MiCuentaController::class, 'cerrarOtrasSesiones'])->name('mi-cuenta.cerrar-otras-sesiones');

        Route::middleware(Permiso::requiere(IdentidadPermiso::Roles))->group(function (): void {
            Route::get('matriz', [MatrizController::class, 'show'])->name('matriz.show');
            Route::put('matriz', [MatrizController::class, 'update'])->name('matriz.update');
            Route::post('roles', [MatrizController::class, 'crearRol'])->name('roles.store');
            Route::patch('roles/{rol:uuid}', [MatrizController::class, 'editarRol'])->name('roles.update');
            Route::delete('roles/{rol:uuid}', [MatrizController::class, 'borrarRol'])->name('roles.destroy');
        });
    });
});
