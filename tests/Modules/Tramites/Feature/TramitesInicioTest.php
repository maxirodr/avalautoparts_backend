<?php

declare(strict_types=1);

beforeEach(fn () => sembrarBase());

it('administración entra a sus trámites, obleas y catálogo desde el inicio, con lo que no puede esperar', function (): void {
    actingAsWithPermissions(['tramites.gestionar', 'tramites.obleas', 'tramites.catalogo']);

    $this->getJson('/api/v1/identidad/inicio')->assertOk()
        ->assertJsonPath('data.abre', null)
        ->assertJsonPath('data.accesos.*.clave', ['tramites', 'obleas', 'catalogo_de_piezas'])
        ->assertJsonPath('data.numeros.*.clave', ['tramites_por_vencer', 'tramites_por_finalizar', 'reiterativos_por_confirmar'])
        ->assertJsonPath('data.numeros.*.acceso', ['tramites', 'tramites', 'tramites'])
        ->assertJsonPath('data.numeros.*.valor', [0, 0, 0]);
});

it('cada quien ve solo las pantallas de Trámites que puede abrir, sin los números de quien los lleva', function (string $permiso, array $accesos): void {
    actingAsWithPermissions([$permiso]);

    $this->getJson('/api/v1/identidad/inicio')->assertOk()
        ->assertJsonPath('data.accesos.*.clave', $accesos)
        // Quien autoriza excepciones ve sus pedidos por autorizar (desde la Entrega 2 autoriza el desarme con el
        // trámite sin finalizar, §6.3), que es un número de Identidad: ninguno de los de quien lleva los trámites.
        ->assertJsonPath('data.numeros.*.clave', $permiso === 'tramites.autorizar_excepcion' ? ['autorizaciones_pendientes'] : []);
})->with([
    'depósito' => ['stock.pegar_oblea', ['obleas_para_pegar']],
    'vendedor' => ['tramites.pedir_urgente', ['pedir_urgente']],
    'supervisión' => ['tramites.seguir', ['tramites', 'obleas']],
    'solo lectura' => ['tramites.consultar', ['tramites', 'obleas', 'catalogo_de_piezas']],
    'quien finaliza' => ['tramites.finalizar', ['tramites']],
    'autorizar una excepción no abre la bandeja' => ['tramites.autorizar_excepcion', []],
]);

it('los roles de arranque llegan a Trámites desde su inicio sin cambiar dónde abren', function (string $rol, ?string $abre, array $deTramites): void {
    actingAsRolInicial($rol);

    $respuesta = $this->getJson('/api/v1/identidad/inicio')->assertOk()->assertJsonPath('data.abre.clave', $abre);
    $claves = array_column($respuesta->json('data.accesos'), 'clave');

    expect(array_values(array_intersect($claves, ['tramites', 'obleas', 'catalogo_de_piezas', 'obleas_para_pegar', 'pedir_urgente'])))->toBe($deTramites);
})->with([
    // DH-30: con la consulta de stock le sobra un acceso; Stock de obleas sigue en su menú.
    ['Supervisión y dirección', 'ocupacion', ['tramites']],
    ['Vendedor', 'consulta_stock', ['pedir_urgente']],
]);
