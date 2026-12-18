<?php

declare(strict_types=1);

use App\Models\User;
use App\Modules\Avisos\Contracts\Avisador;
use App\Modules\Avisos\Contracts\AvisoParaPersonas;
use App\Modules\Avisos\Domain\Models\AvisoDestinatario;
use App\Modules\Avisos\Domain\Models\PreferenciaAviso;
use App\Modules\Avisos\Infrastructure\Mail\AvisoMail;
use Illuminate\Mail\MailManager;
use Illuminate\Support\Facades\Mail;

beforeEach(function (): void {
    sembrarBase();
    Mail::fake();
    $this->withHeaders(['Origin' => ORIGEN_SPA, 'Referer' => ORIGEN_SPA.'/']);
});

function avisarUno(User $user, string $clave = 'pieza_llego:pieza:0001'): void
{
    app(Avisador::class)->avisar(new AvisoParaPersonas('pieza_llego', 'La pieza llegó a tu sucursal', "Ya podés entregarla.\n\nRP 1234.", [$user->id], $clave));
}

it('arranca con el correo desactivado: el aviso queda solo dentro del sistema', function (): void {
    $persona = User::factory()->create();
    avisarUno($persona);

    Mail::assertNothingQueued();
    $this->actingAs($persona)->getJson('/api/v1/avisos/mi-correo')->assertOk()->assertJsonPath('data.recibir_email', false);
});

it('cada persona activa el correo en Mi cuenta sin permiso especial y desde ahí recibe sus avisos también por correo', function (): void {
    $persona = User::factory()->create(['email' => 'persona@e2e.test']);
    $this->actingAs($persona)->putJson('/api/v1/avisos/mi-correo', ['recibir_email' => true])
        ->assertOk()
        ->assertJsonPath('data.recibir_email', true);

    avisarUno($persona);

    Mail::assertQueued(AvisoMail::class, fn (AvisoMail $mail): bool => $mail->hasTo('persona@e2e.test')
        && $mail->queue === 'mail'
        && $mail->afterCommit === true
        && $mail->asunto === 'La pieza llegó a tu sucursal');
    expect(AvisoDestinatario::query()->where('canal', 'email')->where('estado', 'pendiente')->value('email'))->toBe('persona@e2e.test')
        ->and(AvisoDestinatario::query()->where('canal', 'sistema')->count())->toBe(1);
});

it('el reintento de un aviso no manda el correo dos veces', function (): void {
    $persona = User::factory()->create();
    PreferenciaAviso::query()->create(['user_id' => $persona->id, 'recibir_email' => true]);

    avisarUno($persona);
    avisarUno($persona);

    Mail::assertQueuedCount(1);
});

it('a una persona desactivada no le sale el correo', function (): void {
    $baja = User::factory()->create(['activo' => false]);
    PreferenciaAviso::query()->create(['user_id' => $baja->id, 'recibir_email' => true]);

    avisarUno($baja);

    Mail::assertNothingQueued();
});

it('quien administra los avisos activa el correo de otra persona', function (): void {
    $persona = User::factory()->create();
    actingAsWithPermissions(['avisos.configurar']);

    $this->putJson("/api/v1/avisos/preferencias/{$persona->uuid}", ['recibir_email' => true])->assertOk();
    $this->getJson('/api/v1/avisos/preferencias?per_page=100')
        ->assertOk()
        ->assertJsonFragment(['uuid' => $persona->uuid, 'recibir_email' => true]);

    expect(PreferenciaAviso::query()->find($persona->id)?->recibir_email)->toBeTrue();
});

it('sin el permiso no se cambia el correo de otra persona', function (): void {
    $persona = User::factory()->create();
    actingAsWithPermissions(['casos.ver']);

    $this->putJson("/api/v1/avisos/preferencias/{$persona->uuid}", ['recibir_email' => true])->assertForbidden();
    $this->getJson('/api/v1/avisos/preferencias')->assertForbidden();
});

it('al salir el correo queda registrado como enviado, y un reintento no lo repite', function (): void {
    $persona = User::factory()->create();
    PreferenciaAviso::query()->create(['user_id' => $persona->id, 'recibir_email' => true]);
    avisarUno($persona);
    $destinatario = AvisoDestinatario::query()->where('canal', 'email')->firstOrFail();
    $mail = (new AvisoMail($destinatario->id, 'Asunto', 'Cuerpo', true))->to('persona@e2e.test');
    $mailer = (new MailManager(app()))->mailer('array');

    $mail->send($mailer);
    $mail->send($mailer);

    expect($destinatario->refresh()->estado->value)->toBe('enviado')
        ->and($destinatario->enviado_at)->not->toBeNull()
        ->and($mailer->getSymfonyTransport()->messages()->count())->toBe(1);
});

it('si el correo no sale, queda registrado como fallido con el motivo', function (): void {
    $persona = User::factory()->create();
    PreferenciaAviso::query()->create(['user_id' => $persona->id, 'recibir_email' => true]);
    avisarUno($persona);
    $destinatario = AvisoDestinatario::query()->where('canal', 'email')->firstOrFail();

    (new AvisoMail($destinatario->id, 'Asunto', 'Cuerpo', true))->failed(new RuntimeException('Buzón inexistente'));

    expect($destinatario->refresh()->estado->value)->toBe('fallido')
        ->and($destinatario->error)->toBe('Buzón inexistente');
});
