<?php

declare(strict_types=1);

use App\Models\User;
use App\Modules\Identidad\Domain\Models\Area;
use App\Modules\Identidad\Domain\Models\RegistroActividad;
use App\Modules\Identidad\Domain\Models\Rol;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;

beforeEach(function (): void {
    sembrarBase();
    Mail::fake();
});

function area(string $nombre): Area
{
    return Area::query()->where('nombre', $nombre)->firstOrFail();
}

/** Persona sin ningún casillero de la matriz, nombrada administradora del área. */
function administradorDeArea(string $area): User
{
    $user = User::factory()->create(['area_id' => area($area)->id]);
    DB::table('user_area_admin')->insert(['user_id' => $user->id, 'area_id' => area($area)->id, 'created_at' => now()]);

    return $user;
}

it('el administrador general nombra administradores por área y queda registrado', function (): void {
    actingAsRolInicial('Administrador');
    $persona = usuarioConRolInicial('Vendedor', ['name' => 'Encargada de Ventas']);

    $this->putJson('/api/v1/identidad/areas/'.area('Ventas')->uuid.'/administradores', ['personas' => [$persona->uuid]])
        ->assertOk()
        ->assertJsonPath('data', fn (array $areas): bool => collect($areas)->firstWhere('nombre', 'Ventas')['administradores'][0]['nombre'] === 'Encargada de Ventas');

    expect(DB::table('user_area_admin')->where('user_id', $persona->id)->where('area_id', area('Ventas')->id)->exists())->toBeTrue()
        ->and(RegistroActividad::query()->where('accion', 'identidad.administradores_de_area')->sole()->detalle['agregados'])->toBe(['Encargada de Ventas']);
});

it('sin el casillero de delegar no se nombran administradores de área', function (): void {
    actingAsWithPermissions(['identidad.usuarios']);

    $this->putJson('/api/v1/identidad/areas/'.area('Ventas')->uuid.'/administradores', ['personas' => []])->assertForbidden();
});

it('el administrador de área da de alta a su gente con roles de su área', function (): void {
    $this->actingAs(administradorDeArea('Ventas'));

    $this->postJson('/api/v1/identidad/usuarios', [
        'nombre' => 'Vendedora Nueva', 'usuario' => 'vendedora.nueva', 'email' => 'vendedora.nueva@e2e.test',
        'area' => area('Ventas')->uuid, 'roles' => [Rol::query()->where('nombre', 'Vendedor')->value('uuid')],
    ])->assertCreated()->assertJsonPath('data.area.nombre', 'Ventas');
});

it('el administrador de área no da de alta gente de otra área ni con roles que no administra', function (): void {
    $this->actingAs(administradorDeArea('Ventas'));
    $datos = ['nombre' => 'Otra Persona', 'usuario' => 'otra.persona', 'email' => 'otra.persona@e2e.test'];

    $this->postJson('/api/v1/identidad/usuarios', [...$datos, 'area' => area('Compras')->uuid, 'roles' => []])->assertForbidden();
    $this->postJson('/api/v1/identidad/usuarios', [...$datos, 'area' => null, 'roles' => []])->assertForbidden();
    $this->postJson('/api/v1/identidad/usuarios', [...$datos, 'area' => area('Ventas')->uuid, 'roles' => [Rol::query()->where('nombre', 'Administración')->value('uuid')]])
        ->assertForbidden();
});

it('el administrador de área no puede tocar a un usuario de otra área: le responde igual que si no existiera', function (): void {
    $this->actingAs(administradorDeArea('Ventas'));
    $deOtraArea = usuarioConRolInicial('Administración', ['area_id' => area('Administración')->id]);
    $nadie = '019b0000-0000-7000-8000-000000000000';
    $pedidos = [
        fn (string $uuid) => $this->getJson("/api/v1/identidad/usuarios/{$uuid}"),
        fn (string $uuid) => $this->patchJson("/api/v1/identidad/usuarios/{$uuid}", ['activo' => false]),
        fn (string $uuid) => $this->putJson("/api/v1/identidad/usuarios/{$uuid}/ajustes/stock.consultar", ['efecto' => 'concede', 'motivo' => 'Prueba']),
    ];

    foreach ($pedidos as $pedir) {
        $ajeno = $pedir($deOtraArea->uuid);
        $inexistente = $pedir($nadie);
        $ajeno->assertNotFound();
        expect($ajeno->json())->toBe($inexistente->json())->and($inexistente->status())->toBe(404);
    }

    expect(DB::table('user_permiso_ajuste')->where('user_id', $deOtraArea->id)->exists())->toBeFalse();

    expect($deOtraArea->fresh()?->activo)->toBeTrue();
});

it('el administrador de área no puede otorgar un permiso que él no administra', function (): void {
    $this->actingAs(administradorDeArea('Ventas'));
    $suyo = usuarioConRolInicial('Vendedor', ['area_id' => area('Ventas')->id]);

    $this->putJson("/api/v1/identidad/usuarios/{$suyo->uuid}/ajustes/casos.crear", ['efecto' => 'concede', 'motivo' => 'Prueba'])->assertForbidden();
    $this->putJson("/api/v1/identidad/usuarios/{$suyo->uuid}/ajustes/stock.ver_precios", ['efecto' => 'quita', 'motivo' => 'No ve precios'])->assertOk();
});

it('el administrador de área ve solo a la gente de sus áreas', function (): void {
    $this->actingAs(administradorDeArea('Ventas'));
    usuarioConRolInicial('Vendedor', ['name' => 'De Ventas', 'area_id' => area('Ventas')->id]);
    usuarioConRolInicial('Predio', ['name' => 'Del Predio', 'area_id' => area('Predio')->id]);

    $this->getJson('/api/v1/identidad/usuarios?estado=con_acceso')
        ->assertOk()
        ->assertJsonPath('data.*.nombre', fn (array $nombres): bool => in_array('De Ventas', $nombres, true) && ! in_array('Del Predio', $nombres, true));
});

it('el administrador de área no toca a otro administrador ni a sí mismo', function (): void {
    $yo = administradorDeArea('Ventas');
    $otro = administradorDeArea('Ventas');
    $this->actingAs($yo);

    $this->patchJson("/api/v1/identidad/usuarios/{$otro->uuid}", ['activo' => false])->assertForbidden();
    $this->putJson("/api/v1/identidad/usuarios/{$yo->uuid}/ajustes/stock.consultar", ['efecto' => 'concede', 'motivo' => 'Para mí'])->assertForbidden();
});

it('quien deja de administrar el área pierde el acceso a la pantalla en la request siguiente', function (): void {
    $admin = administradorDeArea('Ventas');
    $this->actingAs($admin)->getJson('/api/v1/identidad/usuarios')->assertOk();

    DB::table('user_area_admin')->where('user_id', $admin->id)->delete();
    app('auth')->forgetGuards();

    $this->actingAs($admin)->getJson('/api/v1/identidad/usuarios')->assertForbidden();
});

it('el perfil dice si la persona administra personas, también al administrador de un área', function (Closure $persona, bool $administra): void {
    $this->actingAs($persona())->getJson('/api/v1/identidad/me', ['Origin' => ORIGEN_SPA, 'Referer' => ORIGEN_SPA])
        ->assertOk()->assertJsonPath('data.administra_personas', $administra);
})->with([
    'administrador general' => [fn (): User => usuarioConRolInicial('Administrador'), true],
    'administrador de un área' => [fn (): User => administradorDeArea('Ventas'), true],
    'persona común' => [fn (): User => usuarioConRolInicial('Vendedor'), false],
]);
