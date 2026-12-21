<?php

declare(strict_types=1);

use App\Modules\Identidad\Contracts\HechoDeActividad;
use App\Modules\Identidad\Contracts\RegistradorDeActividad;
use App\Modules\Identidad\Domain\Models\RegistroActividad;
use App\Modules\Identidad\Domain\Models\Rol;
use App\Shared\Auth\Actor;
use App\Shared\Auth\Origen;

beforeEach(function (): void {
    sembrarBase();
});

it('registra los ingresos con desde dónde, y los intentos fallidos', function (): void {
    $this->withHeaders(['Origin' => ORIGEN_SPA, 'Referer' => ORIGEN_SPA.'/', 'User-Agent' => 'Celular del predio']);
    $receptor = usuarioConRolInicial('Predio', ['name' => 'Receptor de Prueba', 'usuario' => 'receptor', 'password' => 'clave-de-prueba-1']);

    $this->postJson('/api/v1/identidad/login', ['usuario' => 'receptor', 'password' => 'otra-clave-xx', 'sucursal' => ubicacion('Parque Industrial')->uuid]);
    $this->postJson('/api/v1/identidad/login', ['usuario' => 'receptor', 'password' => 'clave-de-prueba-1', 'sucursal' => ubicacion('Parque Industrial')->uuid])->assertOk();
    $this->postJson('/api/v1/identidad/logout')->assertOk();
    app('auth')->forgetGuards();

    actingAsRolInicial('Administrador');
    $this->getJson("/api/v1/identidad/actividad?categoria=ingresos&persona={$receptor->uuid}")
        ->assertOk()
        ->assertJsonCount(2, 'data')
        ->assertJsonPath('data.0.descripcion', 'Entró al sistema')
        ->assertJsonPath('data.0.persona.nombre', 'Receptor de Prueba')
        ->assertJsonPath('data.0.desde.sucursal', 'Parque Industrial')
        ->assertJsonPath('data.0.desde.ip', '127.0.0.1')
        ->assertJsonPath('data.0.desde.dispositivo', 'Celular del predio')
        ->assertJsonPath('data.1.descripcion', 'Intento de entrar con usuario o contraseña incorrectos')
        ->assertJsonPath('data.1.resultado', 'denegado');
});

it('toda acción que modifica en una ruta con permiso queda registrada, también la denegada', function (): void {
    $vendedor = actingAsRolInicial('Vendedor');
    $this->putJson('/api/v1/identidad/matriz', ['roles' => []])->assertForbidden();

    $registro = RegistroActividad::query()->where('accion', 'identidad.matriz.update')->sole();
    expect($registro->user_id)->toBe($vendedor->id)->and($registro->resultado->value)->toBe('denegado');

    actingAsRolInicial('Administrador');
    $this->getJson('/api/v1/identidad/actividad?resultado=denegado')
        ->assertOk()->assertJsonPath('data.0.descripcion', 'Crear roles y tildar qué ve y qué hace cada uno')
        ->assertJsonPath('data.0.detalle', null);
});

it('no duplica lo que la acción ya registró con su antes y después, y traduce los permisos del detalle', function (): void {
    actingAsRolInicial('Administrador');
    $rol = Rol::query()->where('nombre', 'Vendedor')->firstOrFail();
    $permisos = [...$rol->permisos()->pluck('clave')->all(), 'casos.ver'];

    $this->putJson('/api/v1/identidad/matriz', ['roles' => [['uuid' => $rol->uuid, 'permisos' => $permisos]]])->assertOk();

    expect(RegistroActividad::query()->where('accion', 'identidad.matriz.update')->exists())->toBeFalse();
    $this->getJson('/api/v1/identidad/actividad?accion=identidad.matriz_cambiada')
        ->assertOk()->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.descripcion', 'Cambió los permisos de un rol')
        ->assertJsonPath('data.0.detalle.agregados', ['Ver el caso del vehículo y su ficha']);
});

it('otro módulo deja huella de una excepción y se filtra con solo excepciones', function (): void {
    $vendedor = usuarioConRolInicial('Vendedor');
    app(RegistradorDeActividad::class)->registrar(new HechoDeActividad(
        accion: 'ordenes.aviso_stock_omitido',
        descripcion: 'Pidió el desarme con el aviso de stock a la vista',
        actor: new Actor($vendedor, new Origen('10.0.0.8', 'Mostrador')),
        excepcion: true,
    ));

    actingAsRolInicial('Supervisión y dirección');
    $this->getJson('/api/v1/identidad/actividad?categoria=excepciones')
        ->assertOk()->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.descripcion', 'Pidió el desarme con el aviso de stock a la vista')
        ->assertJsonPath('data.0.excepcion', true)
        ->assertJsonPath('data.0.detalle', null);

    $this->getJson('/api/v1/identidad/actividad/acciones')
        ->assertOk()->assertJsonFragment(['accion' => 'ordenes.aviso_stock_omitido', 'etiqueta' => 'Pidió el desarme con el aviso de stock a la vista']);
});

it('filtra por rango de fechas en hora de Argentina', function (): void {
    $user = usuarioConRolInicial('Vendedor');
    $this->travelTo(now()->setTimezone('America/Argentina/Buenos_Aires')->setDate(2026, 12, 10)->setTime(23, 30));
    app(RegistradorDeActividad::class)->registrar(new HechoDeActividad('ventas.prueba', 'Algo del 10', new Actor($user, Origen::sistema())));
    $this->travelTo(now()->addHour());
    app(RegistradorDeActividad::class)->registrar(new HechoDeActividad('ventas.prueba', 'Algo del 11', new Actor($user, Origen::sistema())));

    actingAsRolInicial('Administrador');
    $this->getJson('/api/v1/identidad/actividad?desde=2026-12-10&hasta=2026-12-10&accion=ventas.prueba')
        ->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.descripcion', 'Algo del 10');
});

it('se exporta a Excel con los mismos filtros', function (): void {
    actingAsRolInicial('Administrador');
    usuarioConRolInicial('Vendedor');

    $response = $this->get('/api/v1/identidad/actividad/exportar?categoria=ingresos');

    $response->assertOk()->assertHeader('Content-Type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    expect($response->headers->get('Content-Disposition'))->toContain('registro-de-actividad-')
        ->and(substr((string) $response->streamedContent(), 0, 2))->toBe('PK');
});

it('sin el permiso de ver la actividad no se consulta ni se exporta', function (): void {
    actingAsRolInicial('Vendedor');

    $this->getJson('/api/v1/identidad/actividad')->assertForbidden();
    $this->get('/api/v1/identidad/actividad/exportar')->assertForbidden();
});

it('ofrece en el filtro a todas las personas, también a quien ya no tiene acceso, solo con el permiso de ver la actividad', function (): void {
    $sinAcceso = usuarioConRolInicial('Vendedor', ['name' => 'Aaa Sin Acceso', 'activo' => false]);

    actingAsWithPermissions(['identidad.ver_actividad']);
    $this->getJson('/api/v1/identidad/actividad/personas')
        ->assertOk()
        ->assertJsonPath('data.0', ['uuid' => $sinAcceso->uuid, 'nombre' => 'Aaa Sin Acceso']);

    actingAsWithPermissions(['stock.consultar']);
    $this->getJson('/api/v1/identidad/actividad/personas')->assertForbidden();
});
