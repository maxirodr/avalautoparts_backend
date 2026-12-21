<?php

declare(strict_types=1);

use App\Modules\Stock\Domain\Models\Estanteria;
use Illuminate\Support\Facades\DB;
use Tests\Modules\Stock\Support\Piezas;

beforeEach(function (): void {
    sembrarBase();
    $this->withHeaders(['Origin' => ORIGEN_SPA, 'Referer' => ORIGEN_SPA.'/']);
    DB::table('ubicaciones_funciones')->insert(['ubicacion_id' => ubicacion('Ruta')->id, 'funcion' => 'guarda_autopartes']);
    $this->estanterias = '/api/v1/stock/depositos/'.ubicacion('Ruta')->uuid.'/estanterias';
});

it('crea estanterías con nombre: con capacidad muestra los lugares libres, sin capacidad no limita nada', function (): void {
    actingAsRolInicial('Supervisión y dirección');
    $this->postJson($this->estanterias, ['nombre' => 'B4', 'capacidad' => 2])->assertCreated();
    $this->postJson($this->estanterias, ['nombre' => 'Fondo'])->assertCreated()->assertJsonPath('data.capacidad', null);
    Piezas::nueva(estanteriaId: Estanteria::query()->where('nombre', 'B4')->firstOrFail()->id);

    $this->getJson('/api/v1/stock/depositos')->assertOk()
        ->assertJsonPath('data.0.nombre', 'Ruta')
        ->assertJsonPath('data.0.estanterias.0.libres', 1)
        ->assertJsonPath('data.0.estanterias.1.libres', null);
});

it('no repite el nombre en el mismo depósito y permite corregirlo', function (): void {
    actingAsRolInicial('Supervisión y dirección');
    $uuid = $this->postJson($this->estanterias, ['nombre' => 'B4'])->json('data.uuid');

    $this->postJson($this->estanterias, ['nombre' => 'b4'])->assertUnprocessable()->assertJsonPath('errors.regla', 'estanteria_repetida');
    $this->putJson("/api/v1/stock/estanterias/{$uuid}", ['nombre' => 'B5', 'capacidad' => 10])->assertOk()->assertJsonPath('data.nombre', 'B5');
});

it('una ubicación que no guarda autopartes no lleva estanterías', function (): void {
    actingAsRolInicial('Supervisión y dirección');

    $this->postJson('/api/v1/stock/depositos/'.ubicacion('Centro')->uuid.'/estanterias', ['nombre' => 'B4'])
        ->assertUnprocessable()->assertJsonPath('errors.regla', 'no_es_deposito');
});

it('Depósito y logística ve los depósitos pero no crea estanterías', function (): void {
    actingAsRolInicial('Depósito y logística');

    $this->getJson('/api/v1/stock/depositos')->assertOk();
    $this->postJson($this->estanterias, ['nombre' => 'B4'])->assertForbidden();
});

it('Vendedor no entra a la configuración de los depósitos', function (): void {
    actingAsRolInicial('Vendedor');

    $this->getJson('/api/v1/stock/depositos')->assertForbidden();
});
