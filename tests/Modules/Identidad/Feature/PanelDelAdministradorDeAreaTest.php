<?php

declare(strict_types=1);

use App\Models\User;
use App\Modules\Identidad\Domain\Models\Area;
use App\Modules\Identidad\Domain\Models\Permiso;
use App\Modules\Identidad\Domain\Models\Rol;
use Illuminate\Support\Facades\DB;

const ROL_QUE_NO_EXISTE = '019b0000-0000-7000-8000-000000000000';

beforeEach(function (): void {
    sembrarBase();
    usuarioConRolInicial('Administrador'); // siempre queda un administrador general activo
    $this->ventas = Area::query()->where('nombre', 'Ventas')->firstOrFail();
    $this->compras = Area::query()->where('nombre', 'Compras')->firstOrFail();
    $this->admin = User::factory()->create(['area_id' => $this->ventas->id]);
    DB::table('user_area_admin')->insert(['user_id' => $this->admin->id, 'area_id' => $this->ventas->id, 'created_at' => now()]);

    $deVentas = Permiso::query()->where('area_id', $this->ventas->id)->where('protegido', false)->where('obsoleto', false)->orderBy('clave')->get();
    $this->permisoDeVentas = $deVentas[0];
    $this->otroDeVentas = $deVentas[1];
    $this->permisoDeOtraArea = Permiso::query()->where('area_id', '!=', $this->ventas->id)->where('protegido', false)->orderBy('clave')->firstOrFail();
    $this->rolDeVentas = rolDeArea('Mostrador (prueba)', $this->ventas, [$this->permisoDeVentas, $this->permisoDeOtraArea]);
    $this->rolDeCompras = rolDeArea('Compras (prueba)', $this->compras, []);
    $this->actingAs($this->admin);
});

/** @param  list<Permiso>  $permisos */
function rolDeArea(string $nombre, Area $area, array $permisos, bool $fijo = false): Rol
{
    $rol = Rol::query()->create(['nombre' => $nombre, 'area_id' => $area->id, 'fijo' => $fijo, 'activo' => true, 'solo_lectura' => false, 'externo' => false]);
    $rol->permisos()->sync(array_map(fn (Permiso $p): int => $p->id, $permisos));

    return $rol;
}

/** @return list<string> */
function clavesDelRol(Rol $rol): array
{
    return $rol->permisos()->orderBy('clave')->pluck('clave')->all();
}

it('el administrador de un área ve en el panel solo los roles y los permisos de su área, sin protegidos', function (): void {
    $grilla = $this->getJson('/api/v1/identidad/matriz')->assertOk()
        ->assertJsonPath('data.puede_editar', true)->assertJsonPath('data.por_area', true)->json('data');

    expect(collect($grilla['roles'])->pluck('area')->unique()->values()->all())->toBe(['Ventas'])
        ->and(collect($grilla['roles'])->pluck('nombre'))->toContain('Mostrador (prueba)')->not->toContain('Compras (prueba)')
        ->and(collect($grilla['permisos'])->pluck('area')->unique()->values()->all())->toBe(['Ventas'])
        ->and(collect($grilla['permisos'])->where('protegido', true)->all())->toBe([])
        ->and(collect($grilla['roles'])->firstWhere('nombre', 'Mostrador (prueba)')['permisos'])->toBe([$this->permisoDeVentas->clave]);
});

it('tilda y destilda permisos de su área en un rol de su área, y lo que el rol tiene de otras áreas queda como estaba', function (): void {
    $this->putJson('/api/v1/identidad/matriz', ['roles' => [['uuid' => $this->rolDeVentas->uuid, 'permisos' => [$this->otroDeVentas->clave]]]])->assertOk();

    expect(clavesDelRol($this->rolDeVentas))->toBe(collect([$this->otroDeVentas->clave, $this->permisoDeOtraArea->clave])->sort()->values()->all());
});

it('no le da a un rol un permiso que no administra: sin escalamiento y sin cambiar nada', function (): void {
    $antes = clavesDelRol($this->rolDeVentas);
    $protegido = Permiso::query()->where('protegido', true)->firstOrFail();
    $otroDeAfuera = Permiso::query()->where('area_id', '!=', $this->ventas->id)->where('protegido', false)->where('id', '!=', $this->permisoDeOtraArea->id)->firstOrFail();

    foreach ([$otroDeAfuera, $protegido, Permiso::query()->where('clave', 'identidad.administrar_todo')->firstOrFail()] as $permiso) {
        $this->putJson('/api/v1/identidad/matriz', ['roles' => [['uuid' => $this->rolDeVentas->uuid, 'permisos' => [$this->permisoDeVentas->clave, $this->permisoDeOtraArea->clave, $permiso->clave]]]])
            ->assertForbidden();
    }

    expect(clavesDelRol($this->rolDeVentas))->toBe($antes);
});

it('un rol de otra área le responde igual que uno que no existe, y no cambia', function (): void {
    $guardar = fn (string $uuid) => $this->putJson('/api/v1/identidad/matriz', ['roles' => [['uuid' => $uuid, 'permisos' => [$this->permisoDeVentas->clave]]]]);
    $renombrar = fn (string $uuid) => $this->patchJson("/api/v1/identidad/roles/{$uuid}", ['nombre' => 'Otro nombre']);

    foreach ([$guardar, $renombrar] as $pedir) {
        $ajeno = $pedir($this->rolDeCompras->uuid);
        $inexistente = $pedir(ROL_QUE_NO_EXISTE);
        expect($ajeno->status())->toBe($inexistente->status())->toBeIn([404, 422])
            ->and($ajeno->json())->toBe($inexistente->json());
    }

    expect(clavesDelRol($this->rolDeCompras))->toBe([])
        ->and($this->rolDeCompras->refresh()->nombre)->toBe('Compras (prueba)');
});

it('no toca un rol fijo ni un rol que tiene él mismo', function (): void {
    $fijo = rolDeArea('Fijo de ventas (prueba)', $this->ventas, [], fijo: true);
    $propio = rolDeArea('Propio (prueba)', $this->ventas, []);
    $this->admin->roles()->attach($propio->id);

    foreach ([$fijo, $propio] as $rol) {
        $this->putJson('/api/v1/identidad/matriz', ['roles' => [['uuid' => $rol->uuid, 'permisos' => [$this->permisoDeVentas->clave]]]])->assertForbidden();
        $this->patchJson("/api/v1/identidad/roles/{$rol->uuid}", ['nombre' => 'Otro nombre'])->assertForbidden();
        expect(clavesDelRol($rol))->toBe([]);
    }

    $grilla = collect($this->getJson('/api/v1/identidad/matriz')->json('data.roles'));
    expect($grilla->firstWhere('nombre', 'Propio (prueba)')['editable'])->toBeFalse()
        ->and($grilla->firstWhere('nombre', 'Fijo de ventas (prueba)')['editable'])->toBeFalse()
        ->and($grilla->firstWhere('nombre', 'Mostrador (prueba)')['editable'])->toBeTrue();
});

it('crea roles solo en su área', function (): void {
    $this->postJson('/api/v1/identidad/roles', ['nombre' => 'Nuevo de ventas', 'area' => $this->ventas->uuid])->assertCreated();
    expect(Rol::query()->where('nombre', 'Nuevo de ventas')->value('area_id'))->toBe($this->ventas->id);

    $this->postJson('/api/v1/identidad/roles', ['nombre' => 'Nuevo de compras', 'area' => $this->compras->uuid])->assertForbidden();
    $this->postJson('/api/v1/identidad/roles', ['nombre' => 'Nuevo sin área'])->assertForbidden();
    $this->postJson('/api/v1/identidad/roles', ['nombre' => 'Copia de compras', 'area' => $this->ventas->uuid, 'basado_en' => [$this->rolDeCompras->uuid]])
        ->assertUnprocessable()->assertJsonPath('errors.regla', 'rol_inexistente');
    $this->postJson('/api/v1/identidad/roles', ['nombre' => 'Copia con lo de afuera', 'area' => $this->ventas->uuid, 'basado_en' => [$this->rolDeVentas->uuid]])
        ->assertForbidden();

    expect(Rol::query()->whereIn('nombre', ['Nuevo de compras', 'Nuevo sin área', 'Copia de compras', 'Copia con lo de afuera'])->exists())->toBeFalse();
});

it('quien no administra un área ni tiene el casillero de roles no entra al panel', function (): void {
    actingAsRolInicial('Vendedor');

    $this->getJson('/api/v1/identidad/matriz')->assertForbidden();
    $this->putJson('/api/v1/identidad/matriz', ['roles' => [['uuid' => $this->rolDeVentas->uuid, 'permisos' => []]]])->assertForbidden();
    $this->postJson('/api/v1/identidad/roles', ['nombre' => 'Nuevo', 'area' => $this->ventas->uuid])->assertForbidden();
});

it('el administrador general sigue viendo y cambiando toda la grilla', function (): void {
    actingAsRolInicial('Administrador');

    $grilla = $this->getJson('/api/v1/identidad/matriz')->assertOk()->assertJsonPath('data.por_area', false)->json('data');
    expect(collect($grilla['roles'])->pluck('nombre'))->toContain('Compras (prueba)')
        ->and(collect($grilla['permisos'])->where('protegido', true)->count())->toBeGreaterThan(0);

    $this->putJson('/api/v1/identidad/matriz', ['roles' => [['uuid' => $this->rolDeCompras->uuid, 'permisos' => [$this->permisoDeOtraArea->clave]]]])->assertOk();
    expect(clavesDelRol($this->rolDeCompras))->toBe([$this->permisoDeOtraArea->clave]);
});

it('al administrador de un área el inicio le ofrece el panel de permisos', function (): void {
    expect(collect($this->getJson('/api/v1/identidad/inicio')->assertOk()->json('data.accesos'))->pluck('clave'))->toContain('permisos');
});
