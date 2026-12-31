<?php

declare(strict_types=1);

use App\Modules\Stock\Domain\Enums\ConfirmacionPieza;
use Illuminate\Support\Facades\DB;
use Tests\Modules\Stock\Support\Piezas;

beforeEach(function (): void {
    sembrarBase();
    $this->withHeaders(['Origin' => ORIGEN_SPA, 'Referer' => ORIGEN_SPA.'/']);
    DB::table('ubicaciones_funciones')->insert(['ubicacion_id' => ubicacion('Ruta')->id, 'funcion' => 'guarda_autopartes']);
    ubicarVehiculo(1, sectorDePrueba());
    $this->capot = Piezas::nueva();
    $this->vehiculo = '/api/v1/stock/vehiculos/'.casoConId(1)->uuid;
});

it('el depósito corrobora lo que llegó: confirma las sugeridas del vehículo', function (): void {
    $persona = actingAsRolInicial('Depósito y logística');

    $this->postJson("{$this->vehiculo}/confirmaciones", ['piezas' => [['uuid' => $this->capot->uuid, 'resultado' => 'confirmada']]])
        ->assertOk()->assertJsonPath('data.revisadas', 1);
    expect($this->capot->fresh()?->confirmada_por)->toBe($persona->id);
});

it('Solo lectura mira las sugeridas y los depósitos, y no confirma ni suma fotos ni arma estanterías', function (): void {
    actingAsRolInicial('Solo lectura');

    $this->getJson('/api/v1/stock/piezas-sugeridas')->assertOk();
    $this->getJson("{$this->vehiculo}/piezas-sugeridas")->assertOk();
    $this->getJson('/api/v1/stock/depositos')->assertOk();
    $this->postJson("{$this->vehiculo}/confirmaciones", ['piezas' => [['uuid' => $this->capot->uuid, 'resultado' => 'confirmada']]])->assertForbidden();
    $this->postJson("/api/v1/stock/piezas/{$this->capot->uuid}/fotos")->assertForbidden();
    $this->postJson('/api/v1/stock/depositos/'.ubicacion('Ruta')->uuid.'/estanterias', ['nombre' => 'B4'])->assertForbidden();
    expect($this->capot->fresh()?->confirmacion)->toBe(ConfirmacionPieza::Sugerida);
});

it('consultan el mostrador el depósito y Supervisión, sin precios; Facturación no', function (string $rol, bool $puede): void {
    actingAsRolInicial($rol);

    $respuesta = $this->getJson('/api/v1/stock/mostrador?rp=99001');
    if (! $puede) {
        $respuesta->assertForbidden();

        return;
    }
    $respuesta->assertOk();
    expect($respuesta->getContent())->not->toContain('"precio');
    $this->getJson("/api/v1/stock/piezas/{$this->capot->uuid}")->assertOk();
})->with([
    'depósito' => ['Depósito y logística', true],
    'supervisión' => ['Supervisión y dirección', true],
    'facturación' => ['Facturación', false],
]);

it('Supervisión no mira las sugeridas', function (): void {
    actingAsRolInicial('Supervisión y dirección');

    $this->getJson('/api/v1/stock/piezas-sugeridas')->assertForbidden();
});

it('el inicio con el mostrador no pasa de cuatro accesos', function (string $rol, array $accesos): void {
    actingAsRolInicial($rol);

    $inicio = $this->getJson('/api/v1/identidad/inicio')->assertOk();
    expect(array_column($inicio->json('data.accesos'), 'clave'))->toBe($accesos);
})->with([
    'depósito' => ['Depósito y logística', ['logistica', 'obleas_para_pegar', 'consulta_stock', 'piezas_sugeridas']],
    // DH-30: le sobran y gana el primero de cada módulo, en el orden acordado; con la Entrega 2 entra el tablero de
    // órdenes (C.5) y el Registro de actividad y Stock de obleas siguen en su menú.
    'supervisión' => ['Supervisión y dirección', ['ocupacion', 'tramites', 'consulta_stock', 'ordenes_desarme']],
]);
