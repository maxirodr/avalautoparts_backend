<?php

declare(strict_types=1);

use App\Models\User;
use App\Modules\Avisos\Contracts\Avisador;
use App\Modules\Avisos\Contracts\AvisoParaPersonas;
use App\Modules\Avisos\Contracts\SujetoDelAviso;
use App\Modules\Avisos\Domain\Models\Aviso;
use App\Modules\Avisos\Domain\Models\AvisoDestinatario;
use Illuminate\Support\Facades\Mail;

beforeEach(function (): void {
    sembrarBase();
    Mail::fake();
    $this->withHeaders(['Origin' => ORIGEN_SPA, 'Referer' => ORIGEN_SPA.'/']);
});

/** @param  list<int>  $userIds */
function avisarA(array $userIds, string $clave = 'orden_pedida:orden:0001', string $titulo = 'Nueva orden de desarme'): string
{
    return app(Avisador::class)->avisar(new AvisoParaPersonas(
        tipo: 'orden_pedida',
        titulo: $titulo,
        cuerpo: 'Hay una orden nueva para el RP 1234.',
        userIds: $userIds,
        idempotencyKey: $clave,
        sujeto: new SujetoDelAviso('orden', '0193f5a2-0000-7000-8000-000000000001'),
    ));
}

it('deja el aviso contra cada persona que tiene que enterarse, sin leer y con el acceso a lo que lo originó', function (): void {
    $vendedor = User::factory()->create();
    $buscador = User::factory()->create();
    avisarA([$vendedor->id, $buscador->id]);

    $this->actingAs($vendedor)->getJson('/api/v1/avisos')
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.titulo', 'Nueva orden de desarme')
        ->assertJsonPath('data.0.leido', false)
        ->assertJsonPath('data.0.sujeto', ['tipo' => 'orden', 'uuid' => '0193f5a2-0000-7000-8000-000000000001'])
        ->assertJsonPath('meta.total', 1);

    expect(AvisoDestinatario::query()->where('user_id', $buscador->id)->where('canal', 'sistema')->count())->toBe(1);
});

it('un doble clic o un reintento con la misma clave no duplica el aviso', function (): void {
    $persona = User::factory()->create();

    $primero = avisarA([$persona->id]);
    $segundo = avisarA([$persona->id], titulo: 'Otro título del reintento');

    expect($segundo)->toBe($primero)
        ->and(Aviso::query()->count())->toBe(1)
        ->and(AvisoDestinatario::query()->count())->toBe(1);
});

it('cada persona ve solo sus avisos', function (): void {
    $una = User::factory()->create();
    $otra = User::factory()->create();
    avisarA([$una->id], 'a:1');
    avisarA([$otra->id], 'a:2', 'Solo para la otra');

    $this->actingAs($una)->getJson('/api/v1/avisos')
        ->assertJsonCount(1, 'data')
        ->assertJsonMissing(['titulo' => 'Solo para la otra']);
});

it('marca un aviso como leído solo para quien lo lee', function (): void {
    $una = User::factory()->create();
    $otra = User::factory()->create();
    $uuid = avisarA([$una->id, $otra->id]);

    $this->actingAs($una)->postJson("/api/v1/avisos/{$uuid}/leido")->assertOk();
    $this->actingAs($una)->postJson("/api/v1/avisos/{$uuid}/leido")->assertOk();

    $this->actingAs($una)->getJson('/api/v1/avisos')->assertJsonPath('data.0.leido', true);
    $this->actingAs($otra)->getJson('/api/v1/avisos')->assertJsonPath('data.0.leido', false);
});

it('un aviso ajeno responde igual que uno que no existe, y no se marca', function (): void {
    $duenia = User::factory()->create();
    $uuid = avisarA([$duenia->id]);

    $this->actingAs(User::factory()->create());
    $ajeno = $this->postJson("/api/v1/avisos/{$uuid}/leido");
    $inexistente = $this->postJson('/api/v1/avisos/019b0000-0000-7000-8000-000000000000/leido');

    $ajeno->assertNotFound();
    expect($ajeno->json())->toBe($inexistente->json())->and($inexistente->status())->toBe(404);

    expect(AvisoDestinatario::query()->where('estado', 'leido')->exists())->toBeFalse();
});

it('marca todos sus avisos como leídos de una vez y filtra los no leídos', function (): void {
    $persona = User::factory()->create();
    avisarA([$persona->id], 'a:1');
    avisarA([$persona->id], 'a:2');

    $this->actingAs($persona)->getJson('/api/v1/avisos?no_leidos=1')->assertJsonPath('meta.total', 2);
    $this->actingAs($persona)->postJson('/api/v1/avisos/leidos')->assertOk()->assertJsonPath('data.marcados', 2);
    $this->actingAs($persona)->getJson('/api/v1/avisos?no_leidos=1')->assertJsonPath('meta.total', 0);
});

it('el resumen trae la cantidad sin leer y los últimos, y contesta 304 si no cambió nada', function (): void {
    $persona = User::factory()->create();
    avisarA([$persona->id], 'a:1');
    avisarA([$persona->id], 'a:2', 'El más nuevo');

    $respuesta = $this->actingAs($persona)->getJson('/api/v1/avisos/resumen')
        ->assertOk()
        ->assertJsonPath('data.no_leidos', 2)
        ->assertJsonPath('data.ultimos.0.titulo', 'El más nuevo');
    $etag = (string) $respuesta->headers->get('ETag');

    $this->actingAs($persona)->getJson('/api/v1/avisos/resumen', ['If-None-Match' => $etag])->assertStatus(304);

    avisarA([$persona->id], 'a:3');
    $this->actingAs($persona)->getJson('/api/v1/avisos/resumen', ['If-None-Match' => $etag])
        ->assertOk()
        ->assertJsonPath('data.no_leidos', 3);
});

it('la bandeja pide sesión', function (): void {
    $this->getJson('/api/v1/avisos')->assertUnauthorized();
    $this->getJson('/api/v1/avisos/resumen')->assertUnauthorized();
});

it('un aviso sin destinatarios o sin clave no se acepta', function (): void {
    expect(fn () => new AvisoParaPersonas('orden_pedida', 'Título', 'Cuerpo', [], 'clave'))->toThrow(InvalidArgumentException::class)
        ->and(fn () => new AvisoParaPersonas('orden_pedida', 'Título', 'Cuerpo', [1], ' '))->toThrow(InvalidArgumentException::class);
});
