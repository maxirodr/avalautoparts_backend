<?php

declare(strict_types=1);

use App\Modules\Identidad\Database\Seeders\MatrizInicialSeeder;
use App\Modules\Identidad\Domain\Models\Rol;
use App\Modules\Tramites\Domain\Models\Tramite;
use Tests\Modules\Tramites\Support\Bajas;

beforeEach(function (): void {
    sembrarBase();
    $this->withHeaders(['Origin' => ORIGEN_SPA, 'Referer' => ORIGEN_SPA.'/']);
});

/** @return list<string> */
function consultasDelTramite(Tramite $tramite, string $caso): array
{
    return [
        '/api/v1/tramites/bandeja?cola=por_enviar',
        '/api/v1/tramites/bandeja/totales',
        '/api/v1/tramites/por-definir',
        '/api/v1/tramites/reenvios',
        "/api/v1/tramites/casos/{$caso}",
        "/api/v1/tramites/{$tramite->uuid}",
        "/api/v1/tramites/{$tramite->uuid}/piezas-posibles",
        "/api/v1/tramites/{$tramite->uuid}/planillas",
        '/api/v1/tramites/piezas-que-se-piden?tipo_vehiculo=auto',
        '/api/v1/tramites/catalogo',
        '/api/v1/tramites/obleas',
        '/api/v1/tramites/obleas/resumen',
        '/api/v1/tramites/obleas/compras',
        '/api/v1/tramites/obleas/para-pegar',
    ];
}

it('deja al perfil de solo lectura mirar todo el trámite y las obleas', function (): void {
    $tramite = Bajas::enviada(1);
    actingAsRolInicial(MatrizInicialSeeder::SOLO_LECTURA);

    foreach (consultasDelTramite($tramite, casoConId(1)->uuid) as $consulta) {
        $this->getJson($consulta)->assertOk();
    }
});

it('no le deja cambiar nada al perfil de solo lectura', function (): void {
    $tramite = Bajas::enviada(1);
    actingAsRolInicial(MatrizInicialSeeder::SOLO_LECTURA);

    $this->postJson("/api/v1/tramites/{$tramite->uuid}/finalizar")->assertForbidden();
    $this->putJson("/api/v1/tramites/{$tramite->uuid}/correo-registro", ['correo' => 'registro@e2e.test'])->assertForbidden();
    $this->putJson('/api/v1/tramites/catalogo/pedidas', ['piezas' => [fake()->uuid()], 'pedida' => true])->assertForbidden();
    $this->postJson('/api/v1/tramites/obleas/compras', ['tipo' => 'definitiva', 'cantidad' => 1, 'fecha' => '2026-01-01'])->assertForbidden();

    expect(Tramite::query()->sole()->estado->value)->toBe('enviado');
});

it('el casillero de consultar los trámites es solo del rol de solo lectura', function (): void {
    $titulares = Rol::query()->whereHas('permisos', fn ($q) => $q->where('clave', 'tramites.consultar'))->pluck('nombre')->all();

    expect($titulares)->toBe([MatrizInicialSeeder::SOLO_LECTURA]);
});

it('supervisión sigue el trámite sin cambiar nada y sin ver las compras de obleas', function (): void {
    $tramite = Bajas::enviada(1);
    actingAsRolInicial('Supervisión y dirección');
    $ve = [
        '/api/v1/tramites/bandeja?cola=por_enviar',
        '/api/v1/tramites/bandeja/totales',
        '/api/v1/tramites/por-definir',
        '/api/v1/tramites/reenvios',
        '/api/v1/tramites/casos/'.casoConId(1)->uuid,
        "/api/v1/tramites/{$tramite->uuid}",
        "/api/v1/tramites/{$tramite->uuid}/planillas",
        '/api/v1/tramites/obleas',
        '/api/v1/tramites/obleas/resumen',
    ];
    foreach ($ve as $consulta) {
        $this->getJson($consulta)->assertOk();
    }

    foreach (['/api/v1/tramites/obleas/compras', '/api/v1/tramites/catalogo', '/api/v1/tramites/obleas/para-pegar', "/api/v1/tramites/{$tramite->uuid}/piezas-posibles", '/api/v1/tramites/piezas-que-se-piden?tipo_vehiculo=auto'] as $consulta) {
        $this->getJson($consulta)->assertForbidden();
    }
    $this->postJson("/api/v1/tramites/{$tramite->uuid}/finalizar")->assertForbidden();
});

it('el casillero de seguir los trámites es de Supervisión y de Solo lectura', function (): void {
    $titulares = Rol::query()->whereHas('permisos', fn ($q) => $q->where('clave', 'tramites.seguir'))->orderBy('nombre')->pluck('nombre')->all();

    expect($titulares)->toBe([MatrizInicialSeeder::SOLO_LECTURA, 'Supervisión y dirección']);
});
