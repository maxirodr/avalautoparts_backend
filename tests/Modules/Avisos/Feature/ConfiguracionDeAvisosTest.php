<?php

declare(strict_types=1);

use App\Models\User;
use App\Modules\Avisos\Contracts\RegistroMensajesPreseteados;
use App\Modules\Avisos\Domain\Models\PlantillaAviso;
use App\Modules\Identidad\Database\Seeders\MatrizInicialSeeder;
use Tests\Modules\Avisos\Support\DirectorioTramitadoresFalso;

beforeEach(function (): void {
    sembrarBase();
    DirectorioTramitadoresFalso::instalar();
    $this->withHeaders(['Origin' => ORIGEN_SPA, 'Referer' => ORIGEN_SPA.'/']);
});

const LECTURAS_DE_AVISOS = [
    '/api/v1/avisos/preferencias', '/api/v1/avisos/suscripciones/fuera_de_horario', '/api/v1/avisos/suscripciones/factura_faltante',
    '/api/v1/avisos/plantillas', '/api/v1/avisos/companias/1/tramitadores', '/api/v1/avisos/companias/1/envios',
];

it('solo lectura ve la configuración de los avisos', function (): void {
    actingAsRolInicial(MatrizInicialSeeder::SOLO_LECTURA);

    foreach (LECTURAS_DE_AVISOS as $ruta) {
        $this->getJson($ruta)->assertOk();
    }
});

it('solo lectura no cambia nada de los avisos', function (): void {
    $persona = User::factory()->create();
    actingAsRolInicial(MatrizInicialSeeder::SOLO_LECTURA);
    $nadie = ['personas' => [], 'roles' => [], 'permisos' => []];

    $this->putJson("/api/v1/avisos/preferencias/{$persona->uuid}", ['recibir_email' => true])->assertForbidden();
    $this->putJson('/api/v1/avisos/suscripciones/fuera_de_horario', $nadie)->assertForbidden();
    $this->putJson('/api/v1/avisos/suscripciones/factura_faltante', $nadie)->assertForbidden();
    app(RegistroMensajesPreseteados::class)->registrarMensajePreseteado('Vehículo retirado', 'El vehículo RP {rp} fue retirado.');
    $plantilla = PlantillaAviso::query()->firstOrFail();
    $this->putJson("/api/v1/avisos/plantillas/{$plantilla->uuid}", ['texto' => 'x'])->assertForbidden();
    $this->putJson('/api/v1/avisos/companias/1/tramitadores', ['tramitadores' => []])->assertForbidden();
});

it('quien no consulta ni configura los avisos no ve su configuración', function (string $rol): void {
    actingAsRolInicial($rol);

    foreach (['/api/v1/avisos/preferencias', '/api/v1/avisos/suscripciones/fuera_de_horario', '/api/v1/avisos/plantillas'] as $ruta) {
        $this->getJson($ruta)->assertForbidden();
    }
})->with(['Vendedor', 'Predio', 'Supervisión y dirección']);

it('administración sigue viendo los tramitadores y los envíos de las compañías', function (): void {
    actingAsRolInicial('Administración');

    $this->getJson('/api/v1/avisos/companias/1/tramitadores')->assertOk();
    $this->getJson('/api/v1/avisos/companias/1/envios')->assertOk();
});

it('a quién se avisa que falta una factura de compra lo elige quien lleva los pagos', function (): void {
    $elegida = User::factory()->create();
    actingAsWithPermissions(['casos.pagos']);

    $this->putJson('/api/v1/avisos/suscripciones/factura_faltante', ['personas' => [$elegida->uuid], 'roles' => [], 'permisos' => []])
        ->assertOk()->assertJsonPath('data.personas.0.uuid', $elegida->uuid);
    $this->getJson('/api/v1/avisos/suscripciones/factura_faltante')->assertOk()->assertJsonCount(1, 'data.personas');
});

it('cada aviso lo configura su permiso: los pagos no eligen a quién avisar del horario, ni los horarios a quién de las facturas', function (): void {
    $nadie = ['personas' => [], 'roles' => [], 'permisos' => []];

    actingAsWithPermissions(['casos.pagos']);
    $this->getJson('/api/v1/avisos/suscripciones/fuera_de_horario')->assertForbidden();
    $this->putJson('/api/v1/avisos/suscripciones/fuera_de_horario', $nadie)->assertForbidden();

    actingAsWithPermissions(['identidad.franjas']);
    $this->getJson('/api/v1/avisos/suscripciones/factura_faltante')->assertForbidden();
    $this->putJson('/api/v1/avisos/suscripciones/factura_faltante', $nadie)->assertForbidden();
    $this->putJson('/api/v1/avisos/suscripciones/fuera_de_horario', $nadie)->assertOk();
});

it('el administrador del sistema sigue eligiendo a quién se avisa del horario, y la factura faltante es de Administración', function (): void {
    actingAsRolInicial('Administrador');
    $nadie = ['personas' => [], 'roles' => [], 'permisos' => []];

    $this->getJson('/api/v1/avisos/suscripciones/fuera_de_horario')->assertOk();
    $this->getJson('/api/v1/avisos/suscripciones/factura_faltante')->assertForbidden();
    $this->putJson('/api/v1/avisos/suscripciones/factura_faltante', $nadie)->assertForbidden();

    actingAsRolInicial('Administración');
    $this->putJson('/api/v1/avisos/suscripciones/factura_faltante', $nadie)->assertOk();
});

it('un tipo de aviso que ningún módulo declaró no existe', function (): void {
    actingAsWithPermissions(['avisos.configurar']);

    $this->getJson('/api/v1/avisos/suscripciones/no_existe')->assertNotFound();
    $this->putJson('/api/v1/avisos/suscripciones/no_existe', ['personas' => [], 'roles' => [], 'permisos' => []])->assertNotFound();
});
