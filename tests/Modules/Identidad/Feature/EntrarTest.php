<?php

declare(strict_types=1);

use App\Modules\Identidad\Domain\Models\RegistroActividad;
use Illuminate\Support\Facades\DB;

beforeEach(function (): void {
    sembrarBase();
    $this->withHeaders(['Origin' => ORIGEN_SPA, 'Referer' => ORIGEN_SPA.'/']);
});

function entrar(string $usuario, string $password, string $sucursalUuid): Illuminate\Testing\TestResponse
{
    return test()->postJson('/api/v1/identidad/login', ['usuario' => $usuario, 'password' => $password, 'sucursal' => $sucursalUuid]);
}

it('lista las sucursales para la pantalla de entrar sin pedir sesión', function (): void {
    $this->getJson('/api/v1/identidad/sucursales')
        ->assertOk()
        ->assertJsonPath('data.0.nombre', 'Centro')
        ->assertJsonCount(5, 'data');
});

it('entra con usuario, contraseña y sucursal, y ve solo lo que su rol le habilita', function (): void {
    usuarioConRolInicial('Vendedor', ['usuario' => 'vendedor.centro', 'password' => 'clave-de-prueba-1']);

    entrar('vendedor.centro', 'clave-de-prueba-1', ubicacion('Centro')->uuid)
        ->assertOk()
        ->assertJsonPath('data.usuario', 'vendedor.centro')
        ->assertJsonPath('data.sucursal.nombre', 'Centro')
        ->assertJsonPath('data.roles.0.nombre', 'Vendedor')
        ->assertJsonPath('data.permisos', fn (array $p): bool => in_array('ventas.crear', $p, true) && ! in_array('casos.crear', $p, true));

    $this->getJson('/api/v1/identidad/me')->assertOk()->assertJsonPath('data.usuario', 'vendedor.centro');
    expect(RegistroActividad::query()->where('accion', 'auth.login')->where('resultado', 'ok')->exists())->toBeTrue();
});

it('también entra escribiendo el correo en el campo usuario', function (): void {
    usuarioConRolInicial('Vendedor', ['email' => 'persona@e2e.test', 'password' => 'clave-de-prueba-1']);

    entrar('Persona@e2e.test', 'clave-de-prueba-1', ubicacion('Ruta')->uuid)->assertOk();
});

it('responde lo mismo con contraseña mala, usuario inexistente o persona desactivada', function (): void {
    usuarioConRolInicial('Vendedor', ['usuario' => 'activa', 'password' => 'clave-de-prueba-1']);
    usuarioConRolInicial('Vendedor', ['usuario' => 'baja', 'password' => 'clave-de-prueba-1', 'activo' => false]);
    $sucursal = ubicacion('Centro')->uuid;

    $respuestas = [];
    foreach ([['activa', 'otra-clave-xx'], ['nadie', 'clave-de-prueba-1'], ['baja', 'clave-de-prueba-1']] as [$usuario, $password]) {
        $respuestas[] = entrar($usuario, $password, $sucursal)
            ->assertUnprocessable()
            ->assertJsonPath('errors.regla', 'credenciales_invalidas')
            ->assertJsonPath('errors.usuario.0', 'El usuario o la contraseña no son correctos.')
            ->getContent();
    }
    expect(array_unique($respuestas))->toHaveCount(1);

    $this->getJson('/api/v1/identidad/me')->assertUnauthorized();
});

it('no deja entrar en una sucursal que la persona no tiene asignada', function (): void {
    $user = usuarioConRolInicial('Facturación', ['usuario' => 'cajero', 'password' => 'clave-de-prueba-1']);
    DB::table('user_ubicacion')->insert(['user_id' => $user->id, 'ubicacion_id' => ubicacion('Centro')->id, 'principal' => true]);

    entrar('cajero', 'clave-de-prueba-1', ubicacion('Ruta')->uuid)
        ->assertUnprocessable()
        ->assertJsonPath('errors.regla', 'sucursal_no_permitida');

    entrar('cajero', 'clave-de-prueba-1', ubicacion('Centro')->uuid)->assertOk()->assertJsonCount(1, 'data.sucursales');
});

it('frena el login después de 5 intentos fallidos del mismo usuario', function (): void {
    usuarioConRolInicial('Vendedor', ['usuario' => 'insistente', 'password' => 'clave-de-prueba-1']);
    $sucursal = ubicacion('Centro')->uuid;

    foreach (range(1, 5) as $intento) {
        entrar('insistente', 'mala-'.$intento.'-xxxxx', $sucursal)->assertUnprocessable();
    }

    entrar('insistente', 'clave-de-prueba-1', $sucursal)
        ->assertStatus(429)
        ->assertHeader('Retry-After');
});

it('cambia de sucursal sin volver a entrar', function (): void {
    usuarioConRolInicial('Vendedor', ['usuario' => 'movil', 'password' => 'clave-de-prueba-1']);
    entrar('movil', 'clave-de-prueba-1', ubicacion('Centro')->uuid)->assertOk();

    $this->putJson('/api/v1/identidad/sucursal', ['sucursal' => ubicacion('Ruta')->uuid])
        ->assertOk()
        ->assertJsonPath('data.sucursal.nombre', 'Ruta')
        ->assertJsonPath('message', 'Ahora estás trabajando en Ruta.');

    $this->getJson('/api/v1/identidad/me')->assertJsonPath('data.sucursal.nombre', 'Ruta');
});

it('cierra la sesión', function (): void {
    usuarioConRolInicial('Vendedor', ['usuario' => 'saliente', 'password' => 'clave-de-prueba-1']);
    entrar('saliente', 'clave-de-prueba-1', ubicacion('Centro')->uuid)->assertOk();

    $this->postJson('/api/v1/identidad/logout')->assertOk();
    $this->app['auth']->forgetGuards();

    $this->getJson('/api/v1/identidad/me')->assertUnauthorized();
    expect(RegistroActividad::query()->where('accion', 'auth.logout')->exists())->toBeTrue();
});

it('la sesión queda recordada por el turno y se cierra sola cuando termina', function (): void {
    usuarioConRolInicial('Predio', ['usuario' => 'receptor', 'password' => 'clave-de-prueba-1']);
    entrar('receptor', 'clave-de-prueba-1', ubicacion('Parque Industrial')->uuid)
        ->assertOk()
        ->assertJsonPath('data.turno_vence_at', fn (string $vence): bool => now()->addHours(12)->diffInMinutes($vence, true) < 2);

    $this->travel(11)->hours();
    $this->getJson('/api/v1/identidad/me')->assertOk();

    $this->travel(2)->hours();
    $this->app['auth']->forgetGuards();
    $this->getJson('/api/v1/identidad/me')->assertUnauthorized();
});

it('el registro de actividad nunca guarda la contraseña', function (): void {
    usuarioConRolInicial('Vendedor', ['usuario' => 'auditado', 'password' => 'clave-de-prueba-1']);
    entrar('auditado', 'clave-secreta-que-no-va', ubicacion('Centro')->uuid);
    entrar('auditado', 'clave-de-prueba-1', ubicacion('Centro')->uuid);

    $volcado = json_encode(RegistroActividad::query()->get()->map->getAttributes()->map(fn (array $a) => array_map(fn ($v) => is_string($v) ? mb_convert_encoding($v, 'UTF-8', 'UTF-8') : $v, $a)));

    expect($volcado)->not->toContain('clave-secreta-que-no-va')->not->toContain('clave-de-prueba-1')
        ->and(RegistroActividad::query()->where('resultado', 'denegado')->count())->toBe(1);
});
