<?php

declare(strict_types=1);

use App\Modules\Identidad\Database\Seeders\MatrizInicialSeeder;
use App\Modules\Identidad\Domain\Models\Permiso;
use App\Modules\Identidad\Domain\Models\Rol;
use App\Shared\Permisos\CatalogoPermisos;
use App\Shared\Permisos\TipoPermiso;
use Database\Seeders\DatabaseSeeder;

beforeEach(fn () => sembrarBase());

it('arranca con los ocho roles del documento, el perfil de solo lectura y el colaborador externo sin activar', function (): void {
    expect(Rol::query()->where('activo', true)->where('solo_lectura', false)->where('externo', false)->pluck('nombre')->sort()->values()->all())
        ->toBe(['Administración', 'Administrador', 'Buscador', 'Depósito y logística', 'Facturación', 'Predio', 'Supervisión y dirección', 'Vendedor']);

    $soloLectura = Rol::query()->where('nombre', MatrizInicialSeeder::SOLO_LECTURA)->firstOrFail();
    $externo = Rol::query()->where('nombre', MatrizInicialSeeder::COLABORADOR_EXTERNO)->firstOrFail();

    expect($soloLectura->solo_lectura)->toBeTrue()
        ->and($soloLectura->permisos->every(fn (Permiso $p): bool => $p->tipo === TipoPermiso::Lectura))->toBeTrue()
        ->and($soloLectura->permisos)->toHaveCount(Permiso::query()->where('tipo', TipoPermiso::Lectura)->count())
        ->and($externo->activo)->toBeFalse()
        ->and($externo->permisos)->toHaveCount(0);
});

it('deja fijo al Administrador para que nadie lo borre por error', function (): void {
    expect(Rol::query()->where('fijo', true)->pluck('nombre')->all())->toBe(['Administrador']);
});

it('caso complicado son dos permisos protegidos con el mismo titular de arranque', function (): void {
    $protegidos = Permiso::query()->where('protegido', true)->pluck('clave')->sort()->values()->all();
    $titulares = fn (string $clave): array => Rol::query()->whereHas('permisos', fn ($q) => $q->where('clave', $clave))->pluck('nombre')->all();

    expect($protegidos)->toBe(['casos.levantar_complicado', 'casos.marcar_complicado'])
        ->and($titulares('casos.marcar_complicado'))->toBe(['Supervisión y dirección'])
        ->and($titulares('casos.levantar_complicado'))->toBe(['Supervisión y dirección']);
});

it('cada permiso de la matriz inicial existe en el catálogo que declaran los módulos', function (): void {
    $catalogo = app(CatalogoPermisos::class);
    $tildados = Rol::query()->with('permisos')->get()->flatMap(fn (Rol $r) => $r->permisos->pluck('clave'))->unique();

    expect($tildados->reject(fn (string $clave): bool => $catalogo->existe($clave))->all())->toBe([]);
});

it('no vuelve a sembrar la matriz si el cliente ya la tocó: a partir de ahí es suya', function (): void {
    Rol::query()->where('nombre', 'Vendedor')->firstOrFail()->permisos()->detach();

    $this->seed(DatabaseSeeder::class);

    expect(Rol::query()->where('nombre', 'Vendedor')->firstOrFail()->permisos()->count())->toBe(0);
});

it('sincroniza el catálogo sin borrar: lo que deja de declararse queda obsoleto', function (): void {
    $viejo = Permiso::query()->create([
        'clave' => 'stock.permiso_que_ya_no_existe', 'area_id' => Permiso::query()->value('area_id'),
        'tipo' => TipoPermiso::Escritura, 'descripcion' => 'Viejo',
    ]);

    $this->seed(DatabaseSeeder::class);

    expect($viejo->refresh()->obsoleto)->toBeTrue()
        ->and(Permiso::query()->where('clave', 'stock.mover')->value('obsoleto'))->toBeFalse();
});
