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

it('quien elige a quién le llega un aviso recibe la lista de a quién puede elegir', function (string $tipo, string $permiso): void {
    User::factory()->create(['name' => 'Persona Elegible', 'email' => 'elegible@e2e.test']);
    actingAsWithPermissions([$permiso]);

    $this->getJson("/api/v1/avisos/suscripciones/{$tipo}/opciones")->assertOk()
        ->assertJsonPath('data.tipo', $tipo)
        ->assertJsonPath('data.personas', fn (array $personas): bool => collect($personas)->contains('nombre', 'Persona Elegible'))
        ->assertJsonPath('data.roles', fn (array $roles): bool => collect($roles)->contains('nombre', 'Vendedor'))
        ->assertJsonPath('data.permisos', fn (array $permisos): bool => collect($permisos)->contains('clave', 'casos.pagos'));
})->with([
    'factura faltante con los pagos' => ['factura_faltante', 'casos.pagos'],
    'horario con configurar los avisos' => ['fuera_de_horario', 'avisos.configurar'],
    'horario con los horarios' => ['fuera_de_horario', 'identidad.franjas'],
]);

it('solo lectura ve a quién se puede elegir en cada aviso', function (string $tipo): void {
    actingAsRolInicial(MatrizInicialSeeder::SOLO_LECTURA);

    $this->getJson("/api/v1/avisos/suscripciones/{$tipo}/opciones")->assertOk();
})->with(['factura_faltante', 'fuera_de_horario']);

it('sin el permiso que elige ese aviso no se ve a quién se puede elegir', function (string $tipo, string $permiso): void {
    actingAsWithPermissions([$permiso]);

    $this->getJson("/api/v1/avisos/suscripciones/{$tipo}/opciones")->assertForbidden();
})->with([
    'factura faltante con los horarios' => ['factura_faltante', 'identidad.franjas'],
    'factura faltante con configurar los avisos' => ['factura_faltante', 'avisos.configurar'],
    'horario con los pagos' => ['fuera_de_horario', 'casos.pagos'],
    'horario con usuarios' => ['fuera_de_horario', 'identidad.usuarios'],
]);

it('las opciones de un tipo de aviso que no existe responden igual que el tipo en sí', function (): void {
    actingAsWithPermissions(['avisos.configurar']);

    $opciones = $this->getJson('/api/v1/avisos/suscripciones/no_existe/opciones');
    $tipo = $this->getJson('/api/v1/avisos/suscripciones/no_existe');

    $opciones->assertNotFound();
    expect($opciones->json())->toBe($tipo->json());
});

it('las opciones traen solo identificador, nombre y si está activo: ni correo ni datos de contacto', function (): void {
    User::factory()->create(['email' => 'no-se-muestra@e2e.test']);
    actingAsWithPermissions(['casos.pagos']);

    $data = $this->getJson('/api/v1/avisos/suscripciones/factura_faltante/opciones')->assertOk()->json('data');

    expect(array_keys($data))->toBe(['tipo', 'personas', 'roles', 'permisos'])
        ->and(collect($data['personas'])->map(fn (array $p): array => array_keys($p))->unique()->values()->all())->toBe([['uuid', 'nombre', 'activo']])
        ->and(collect($data['roles'])->map(fn (array $r): array => array_keys($r))->unique()->values()->all())->toBe([['uuid', 'nombre', 'activo']])
        ->and(collect($data['permisos'])->map(fn (array $p): array => array_keys($p))->unique()->values()->all())->toBe([['clave', 'descripcion']])
        ->and(json_encode($data))->not->toContain('@e2e.test');
});
