<?php

declare(strict_types=1);

use App\Modules\Avisos\Database\Seeders\PlantillasDelEnteSeeder;
use App\Modules\Avisos\Domain\Models\PlantillaAviso;
use App\Modules\Casos\Contracts\PapelesDelTramite;
use App\Modules\Tramites\Application\Actions\RejectTramiteAction;
use App\Modules\Tramites\Domain\Enums\EnvioReiterativo;
use App\Modules\Tramites\Domain\Models\ReenvioTramite;
use App\Modules\Tramites\Domain\Models\Tramite;
use App\Modules\Tramites\Infrastructure\Mail\ReiterativoMail;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\Mime\Email;
use Tests\Modules\Tramites\Support\Bajas;

const CASILLA_DEL_REGISTRO = 'registro@example.com';

beforeEach(function (): void {
    sembrarBase();
    Storage::fake('local');
    $this->travelTo(CarbonImmutable::parse('2026-12-01 12:00', 'America/Argentina/Buenos_Aires')); // martes
    $this->withHeaders(['Origin' => ORIGEN_SPA, 'Referer' => ORIGEN_SPA.'/']);
    $this->persona = actingAsRolInicial('Administración');
    $this->reenviar = fn (Tramite $t, bool $confirmar = true) => $this->postJson("/api/v1/tramites/{$t->uuid}/reenviar", ['confirmar' => $confirmar]);
    $this->cargarCasilla = fn (Tramite $t, ?string $correo = CASILLA_DEL_REGISTRO) => $this->putJson("/api/v1/tramites/{$t->uuid}/correo-registro", ['correo' => $correo]);
    $this->firmada = fn (string $contenido, string $nombre = 'planilla.pdf', int $casoId = 1) => app(PapelesDelTramite::class)->guardar($casoId, 'formulario_baja_firmado', $contenido, 'application/pdf', $nombre, actorDePrueba());
    $this->salieron = fn (): array => Mail::mailer('array')->getSymfonyTransport()->messages()->map(fn ($m): Email => $m->getOriginalMessage())->all();
    $this->listo = function (): Tramite {
        $tramite = Bajas::enviada(1);
        ($this->firmada)('%PDF-planilla');
        ($this->cargarCasilla)($tramite)->assertOk();

        return $tramite;
    };
});

it('al confirmar sale el correo al registro con la planilla firmada, y queda quién, cuándo, a dónde y si salió', function (): void {
    $tramite = ($this->listo)();

    ($this->reenviar)($tramite, false)->assertConflict()->assertJsonPath('errors.confirmacion.tipo', 'confirmar_reenvio');
    expect(($this->salieron)())->toBe([])->and(ReenvioTramite::query()->count())->toBe(0);

    ($this->reenviar)($tramite)->assertOk();

    [$correo] = ($this->salieron)();
    expect($correo->getTo()[0]->getAddress())->toBe(CASILLA_DEL_REGISTRO)
        ->and($correo->getSubject())->toBe('Reiteramos el envío: trámite de baja del dominio ZZ999ZZ')
        ->and($correo->getAttachments())->toHaveCount(1)
        ->and($correo->getAttachments()[0]->getBody())->toBe('%PDF-planilla')
        ->and($correo->getAttachments()[0]->getFilename())->toBe('planilla.pdf');
    $this->getJson("/api/v1/tramites/{$tramite->uuid}")
        ->assertJsonPath('data.reenvios', 1)
        ->assertJsonPath('data.estado_etiqueta', 'Esperando al ente')
        ->assertJsonPath('data.papeles.formulario_baja_firmado.nombre', 'planilla.pdf')
        ->assertJsonPath('data.ultimo_reenvio.medio', 'correo')
        ->assertJsonPath('data.ultimo_reenvio.correo_registro', CASILLA_DEL_REGISTRO)
        ->assertJsonPath('data.ultimo_reenvio.confirmado_por', $this->persona->name)
        ->assertJsonPath('data.ultimo_reenvio.envio_estado', 'enviado');
});

it('manda la última planilla subida: se reemplaza antes de reenviar', function (): void {
    $tramite = ($this->listo)();
    $reemplazo = ($this->firmada)('%PDF-corregida', 'corregida.pdf');

    ($this->reenviar)($tramite)->assertOk();

    expect(($this->salieron)()[0]->getAttachments()[0]->getBody())->toBe('%PDF-corregida')
        ->and(ReenvioTramite::query()->sole()->documento_caso_id)->toBe($reemplazo->documentoId);
});

it('confirmar dos veces manda un solo correo, esté saliendo o ya haya salido', function (): void {
    $tramite = ($this->listo)();
    Mail::fake();
    ($this->reenviar)($tramite)->assertOk();
    ($this->reenviar)($tramite)->assertOk();

    Mail::assertQueuedCount(1);
    expect(ReenvioTramite::query()->sole()->envio_estado)->toBe(EnvioReiterativo::Pendiente)->and($tramite->refresh()->reenvios)->toBe(0);
});

it('el trabajo repetido en la cola no vuelve a mandar lo que ya salió', function (): void {
    $tramite = ($this->listo)();
    ($this->reenviar)($tramite)->assertOk();
    ($this->reenviar)($tramite)->assertOk();

    Mail::to(CASILLA_DEL_REGISTRO)->send(new ReiterativoMail(ReenvioTramite::query()->sole()->id, 'Asunto', 'Cuerpo'));

    expect(($this->salieron)())->toHaveCount(1)->and($tramite->refresh()->reenvios)->toBe(1);
});

it('no se puede confirmar sin la casilla o sin la planilla firmada, y dice qué falta', function (): void {
    $tramite = Bajas::enviada(1);

    ($this->reenviar)($tramite)->assertUnprocessable()->assertJsonPath('errors.regla', 'falta_correo_registro');
    ($this->cargarCasilla)($tramite, 'no-es-un-correo')->assertUnprocessable()->assertJsonValidationErrorFor('correo');
    ($this->cargarCasilla)($tramite, ' Registro@Example.com ')->assertOk()->assertJsonPath('data.correo_registro', CASILLA_DEL_REGISTRO);
    ($this->reenviar)($tramite)->assertUnprocessable()->assertJsonPath('errors.regla', 'falta_planilla_firmada');

    expect(($this->salieron)())->toBe([])->and(ReenvioTramite::query()->count())->toBe(0);
});

it('el aviso de que está parado no manda nada: espera que alguien confirme', function (): void {
    $tramite = ($this->listo)();
    $this->travelTo(CarbonImmutable::parse('2026-12-14 09:00', 'America/Argentina/Buenos_Aires'));
    $this->artisan('tramites:detectar-reiterativos');

    expect(($this->salieron)())->toBe([])->and($tramite->refresh()->reenvioPropuesto())->not->toBeNull();

    ($this->reenviar)($tramite)->assertOk()->assertJsonPath('data.reenvio_propuesto', false);
    $this->artisan('tramites:detectar-reiterativos');
    expect(($this->salieron)())->toHaveCount(1)->and(ReenvioTramite::query()->count())->toBe(1);

    $this->travel(12)->days();
    $this->artisan('tramites:detectar-reiterativos');
    expect(ReenvioTramite::query()->count())->toBe(2)->and(($this->salieron)())->toHaveCount(1);
});

it('fuera de producción no llega a una casilla real: queda fallido, con su motivo', function (): void {
    $tramite = ($this->listo)();
    config(['mail.default' => 'smtp', 'mail.mailers.smtp.host' => '127.0.0.1', 'mail.mailers.smtp.port' => 1]);

    ($this->reenviar)($tramite)->assertServerError();

    $reenvio = ReenvioTramite::query()->sole();
    expect($reenvio->envio_estado)->toBe(EnvioReiterativo::Fallido)
        ->and($reenvio->envio_error)->toBe('No salió: fuera de producción solo se le escribe a las casillas de prueba.')
        ->and($reenvio->enviado_at)->toBeNull();
    $this->getJson('/api/v1/tramites/reenvios')->assertOk()->assertJsonPath('data.0.envio_estado', 'fallido');
});

it('el que no pudo salir se puede volver a confirmar', function (): void {
    $tramite = ($this->listo)();
    Mail::fake();
    ($this->reenviar)($tramite)->assertOk();
    (new ReiterativoMail(ReenvioTramite::query()->sole()->id, 'Asunto', 'Cuerpo'))->failed(new RuntimeException('Casilla llena'));

    expect($tramite->refresh()->reenvioPropuesto()?->envio_error)->toBe('Casilla llena');
    ($this->reenviar)($tramite)->assertOk()->assertJsonPath('data.ultimo_reenvio.envio_estado', 'pendiente')->assertJsonPath('data.ultimo_reenvio.envio_error', null);
    Mail::assertQueuedCount(2);
    expect(ReenvioTramite::query()->count())->toBe(1);
});

it('si el trámite se aprobó o se rechazó mientras esperaba en la cola, no sale', function (): void {
    $tramite = ($this->listo)();
    Mail::fake();
    ($this->reenviar)($tramite)->assertOk();
    app(RejectTramiteAction::class)->execute($tramite->uuid, 'Rechazo de prueba', actorDePrueba());

    $reenvio = ReenvioTramite::query()->sole();
    expect((new ReiterativoMail($reenvio->id, 'Asunto', 'Cuerpo'))->send(Mail::mailer('array')))->toBeNull()
        ->and($reenvio->refresh()->envio_estado)->toBe(EnvioReiterativo::Fallido);
});

it('lo que se mandó por fuera se anota sin mandar nada', function (): void {
    $tramite = Bajas::enviada(1);

    foreach ([1, 2] as $vez) {
        $this->postJson("/api/v1/tramites/{$tramite->uuid}/reenviado-por-fuera")->assertOk()
            ->assertJsonPath('data.reenvios', 1)
            ->assertJsonPath('data.ultimo_reenvio.medio', 'por_fuera');
    }

    expect(($this->salieron)())->toBe([])->and(ReenvioTramite::query()->sole()->confirmado_por)->toBe($this->persona->id);
});

it('solo la baja física que espera la aprobación tiene reiterativo', function (): void {
    ($this->reenviar)(Bajas::armando(1))->assertUnprocessable()->assertJsonPath('errors.regla', 'tramite_no_espera_aprobacion');
    ($this->reenviar)(Bajas::finalizada(2))->assertUnprocessable()->assertJsonPath('errors.regla', 'tramite_no_espera_aprobacion');

    $digital = Bajas::enviada(3, 'ipv');
    ($this->reenviar)($digital)->assertUnprocessable()->assertJsonPath('errors.regla', 'sin_reiterativo');
    $this->postJson("/api/v1/tramites/{$digital->uuid}/reenviado-por-fuera")->assertUnprocessable();
});

it('Aval edita el texto, volver a sembrar no lo pisa, y a un tramitador no se le ofrece', function (): void {
    $tramite = ($this->listo)();
    $texto = PlantillaAviso::query()->where('tipo_aviso', 'reiterativo_baja')->sole();
    $texto->update(['asunto' => 'Otra vez {dominio}, RP {rp}']);
    $this->seed(PlantillasDelEnteSeeder::class);

    ($this->reenviar)($tramite)->assertOk();

    expect(($this->salieron)()[0]->getSubject())->toBe('Otra vez ZZ999ZZ, RP '.casoConId(1)->rp)
        ->and(PlantillaAviso::query()->paraTramitadores()->where('tipo_aviso', 'reiterativo_baja')->exists())->toBeFalse();

    $texto->update(['activo' => false]);
    $this->travel(1)->days();
    ($this->reenviar)($tramite)->assertUnprocessable()->assertJsonPath('errors.regla', 'falta_texto_reiterativo');
});

it('sin el permiso de tramitar no se reenvía ni se toca la casilla', function (): void {
    $tramite = ($this->listo)();
    actingAsRolInicial('Vendedor');

    ($this->reenviar)($tramite)->assertForbidden();
    ($this->cargarCasilla)($tramite)->assertForbidden();
    $this->postJson("/api/v1/tramites/{$tramite->uuid}/reenviado-por-fuera")->assertForbidden();
});
