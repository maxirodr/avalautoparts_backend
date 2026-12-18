<?php

declare(strict_types=1);

use App\Modules\Ordenes\Contracts\OrdenesPermiso;
use App\Shared\Permisos\Permiso;
use Illuminate\Support\Facades\Route;

beforeEach(function (): void {
    sembrarBase();
    Route::middleware(['api', 'auth:sanctum', Permiso::requiere(OrdenesPermiso::VerPropias, OrdenesPermiso::VerTodas)])
        ->get('/api/v1/_test/ordenes', fn () => ['ok' => true]);
});

it('sin sesión responde 401', function (): void {
    $this->getJson('/api/v1/_test/ordenes')->assertUnauthorized();
});

it('sin ninguno de los permisos responde 403 con el código de acceso', function (): void {
    actingAsWithPermissions(['stock.consultar']);

    $this->getJson('/api/v1/_test/ordenes')
        ->assertForbidden()
        ->assertExactJson(['data' => null, 'message' => 'No tenés permiso para hacer esto.', 'errors' => ['acceso' => 'sin_permiso']]);
});

it('con cualquiera de los permisos listados deja pasar', function (): void {
    actingAsWithPermissions(['ordenes.ver_todas']);

    $this->getJson('/api/v1/_test/ordenes')->assertOk();
});

it('arma el middleware desde el enum del módulo', function (): void {
    expect(Permiso::requiere(OrdenesPermiso::VerPropias, 'ordenes.ver_todas'))->toBe('permiso:ordenes.ver_propias,ordenes.ver_todas');
});
