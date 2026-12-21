<?php

declare(strict_types=1);

use App\Modules\Avisos\Domain\Models\Aviso;
use App\Modules\Casos\Contracts\PapelesDelTramite;
use App\Modules\Casos\Events\CasoEstadoCambiado;
use App\Modules\Casos\Events\TramoIniciado;
use App\Modules\Predio\Events\VehiculoRecibido;
use App\Modules\Tramites\Domain\Models\PedidoUrgente;
use App\Modules\Tramites\Domain\Models\PiezaCatalogo;
use App\Modules\Tramites\Domain\Models\ReenvioTramite;
use App\Modules\Tramites\Domain\Models\Tramite;
use App\Modules\Tramites\Domain\Planillas\Listado\ListadoDeBajas;
use Carbon\CarbonImmutable;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\Modules\Tramites\Support\Bajas;

beforeEach(function (): void {
    sembrarBase();
    Storage::fake('local');
    $this->travelTo(CarbonImmutable::parse('2026-12-01 12:00', 'America/Argentina/Buenos_Aires')); // martes
    $this->withHeaders(['Origin' => ORIGEN_SPA, 'Referer' => ORIGEN_SPA.'/']);
    $this->accion = fn (Tramite $t, string $accion, array $datos = []) => $this->postJson("/api/v1/tramites/{$t->uuid}/{$accion}", $datos);
    $this->enCola = fn (string $cola): array => $this->getJson("/api/v1/tramites/bandeja?cola={$cola}")->assertOk()->json('data.*.vehiculo.caso_uuid');
    $this->recibir = fn (int $casoId) => event(new VehiculoRecibido($casoId, fake()->uuid(), false, null));
    $this->salir = fn (int $casoId) => event(new TramoIniciado($casoId, casoConId($casoId)->uuid, fake()->uuid(), fake()->uuid(), fake()->uuid(), CarbonImmutable::now(), null));
    $this->avisos = fn (string $tipo): int => Aviso::query()->where('tipo', $tipo)->count();
});

it('separa por enviar de esperando aprobación, con cuánto lleva cada una', function (): void {
    Bajas::armando(1);
    Bajas::enviada(2);
    Bajas::finalizada(3);
    $this->travel(4)->days();
    actingAsRolInicial('Administración');

    expect(($this->enCola)('por_enviar'))->toBe([casoConId(1)->uuid])->and(($this->enCola)('esperando_aprobacion'))->toBe([casoConId(2)->uuid]);
    $this->getJson('/api/v1/tramites/bandeja?cola=esperando_aprobacion')->assertJsonPath('data.0.dias_en_el_estado', 4)->assertJsonPath('data.0.semaforo', 'blanco');
    $this->getJson('/api/v1/tramites/bandeja/totales')->assertOk()->assertJsonPath('data.colas.por_enviar', 1)->assertJsonPath('data.en_camino_alcanza_con', 3);
});

it('reparte lo que falta finalizar en cuatro colas, y cada trámite está en una sola', function (): void {
    [$enDeposito, $porVencer] = [Bajas::armando(1), Bajas::armando(2), Bajas::armando(3), Bajas::armando(4)];
    actingAsRolInicial('Administración');
    ($this->recibir)(1);
    ($this->recibir)(2);
    ($this->salir)(3);
    $this->putJson("/api/v1/tramites/{$porVencer->uuid}/fecha-fin", ['fecha' => '2026-02-01'])->assertOk()->assertJsonPath('data.dias_para_vencer', 62);
    $this->putJson("/api/v1/tramites/{$enDeposito->uuid}/fecha-fin", ['fecha' => '2026-11-01'])->assertOk();

    expect(($this->enCola)('finalizar'))->toBe([casoConId(1)->uuid])
        ->and(($this->enCola)('por_vencer'))->toBe([casoConId(2)->uuid])
        ->and(($this->enCola)('en_camino'))->toBe([casoConId(3)->uuid])
        ->and(($this->enCola)('puede_esperar'))->toBe([casoConId(4)->uuid]);

    ($this->recibir)(3);
    expect(($this->enCola)('en_camino'))->toBe([])->and(($this->enCola)('finalizar'))->toHaveCount(2);
});

it('el trámite de un caso anulado sale de la bandeja, y si se deshace la anulación vuelve', function (): void {
    Bajas::armando(1);
    $cambio = fn (string $hacia) => event(new CasoEstadoCambiado(1, casoConId(1)->uuid, null, $hacia, null));
    actingAsRolInicial('Supervisión y dirección');

    $cambio('anulado');
    expect(($this->enCola)('por_enviar'))->toBe([]);
    $cambio('activo');
    expect(($this->enCola)('por_enviar'))->toHaveCount(1);
});

it('se busca por RP o por dominio', function (): void {
    Bajas::armando(1);
    Bajas::armando(2);
    casoConId(2)->vehiculo()->update(['dominio' => 'ZZ888ZZ']);
    actingAsRolInicial('Administración');

    $buscar = fn (string $texto): array => $this->getJson('/api/v1/tramites/bandeja?cola=por_enviar&buscar='.$texto)->assertOk()->json('data.*.vehiculo.caso_uuid');
    expect($buscar('zz 888 zz'))->toBe([casoConId(2)->uuid])->and($buscar((string) casoConId(1)->rp))->toBe([casoConId(1)->uuid])->and($buscar('NADA'))->toBe([]);
});

it('el listado del día carga las fechas de una sola vez y cuenta lo que no pudo cargar', function (): void {
    $uno = Bajas::enviada(1);
    $dos = Bajas::enviada(2);
    casoConId(2)->vehiculo()->update(['dominio' => 'ZZ888ZZ']);
    actingAsRolInicial('Administración');
    $this->putJson("/api/v1/tramites/{$dos->uuid}/fecha-fin", ['fecha' => '2026-10-10'])->assertOk();
    $subir = fn () => $this->post('/api/v1/tramites/fechas-fin', ['archivo' => UploadedFile::fake()->createWithContent('listado.csv', implode("\r\n", [
        'Trámite;Dominio;Fecha de inicio;Fecha fin de trámite',
        '1;ZZ999ZZ;01/09/2026;15/11/2026',
        '2;ZZ888ZZ;01/09/2026;20/11/2026',
        '3;ZZ777ZZ;01/09/2026;20/11/2026',
        '4;ZZ666ZZ;01/09/2026;',
        '5;ZZ555ZZ;01/09/2026;20/11/2027',
    ]))], ['Accept' => 'application/json'])->assertOk();

    $subir()->assertJsonPath('data.cargadas', 1)->assertJsonPath('data.renglones.*.resultado', ['cargada', 'otra_fecha', 'sin_tramite', 'sin_fecha', 'fecha_futura']);
    $subir()->assertJsonPath('data.cargadas', 0)->assertJsonPath('data.renglones.0.resultado', 'ya_estaba');

    expect($uno->refresh()->fecha_fin_tramite?->toDateString())->toBe('2026-11-15')
        ->and($uno->vence_tramite_at?->setTimezone('America/Argentina/Buenos_Aires')->toDateString())->toBe('2027-11-15')
        ->and($uno->plazo_dias_aplicado)->toBe(365)
        ->and($dos->refresh()->fecha_fin_tramite?->toDateString())->toBe('2026-10-10');
});

it('con más de una fecha y sin saber cuál es, no elige', function (): void {
    $bajas = (new ListadoDeBajas)->leer([['ZZ999ZZ', '2026-01-01', '2026-02-02'], ['zz-888-zz', '3/2/2026'], ['texto', '2026-01-01']]);

    expect($bajas)->toHaveCount(2)->and($bajas[0]->fechaFin)->toBeNull()
        ->and($bajas[1]->dominio)->toBe('ZZ888ZZ')->and($bajas[1]->fechaFin?->toDateString())->toBe('2026-02-03');
});

it('la alarma avisa a los 90 y a los 30 días, una vez cada una, y se corta al finalizar', function (): void {
    actingAsRolInicial('Administración');
    $tramite = Bajas::enviada(1);
    $this->putJson("/api/v1/tramites/{$tramite->uuid}/fecha-fin", ['fecha' => '2026-02-28'])->assertOk()->assertJsonPath('data.dias_para_vencer', 89);
    $correr = fn () => $this->artisan('tramites:avisar-vencimientos')->assertSuccessful();

    $correr();
    $this->travel(1)->days();
    $correr();
    expect(($this->avisos)('tramite_por_vencer'))->toBe(1);

    $this->travel(60)->days();
    $correr();
    expect(($this->avisos)('tramite_por_vencer'))->toBe(2);

    ($this->accion)($tramite, 'finalizar')->assertOk();
    $this->travel(20)->days();
    $correr();
    expect(($this->avisos)('tramite_por_vencer'))->toBe(2);
});

it('a los cinco días hábiles sin aprobación avisa y propone reenviar, sin mandar nada solo', function (): void {
    actingAsRolInicial('Administración');
    $tramite = Bajas::enviada(1);
    Bajas::enviada(2, 'ipv');
    $detectar = fn () => $this->artisan('tramites:detectar-reiterativos')->assertSuccessful();

    $this->travelTo(CarbonImmutable::parse('2026-12-07 09:00', 'America/Argentina/Buenos_Aires'));
    $detectar();
    expect(ReenvioTramite::query()->count())->toBe(0);

    $this->travelTo(CarbonImmutable::parse('2026-12-14 09:00', 'America/Argentina/Buenos_Aires'));
    $detectar();
    $detectar();
    expect(ReenvioTramite::query()->sole()->tramite_id)->toBe($tramite->id)->and(ReenvioTramite::query()->sole()->enviado_at)->toBeNull()
        ->and(($this->avisos)('tramite_sin_avanzar'))->toBe(1);
    $this->getJson('/api/v1/tramites/reenvios')->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.tramite.uuid', $tramite->uuid);
});

it('para reenviar pide confirmar, y queda con qué archivo salió', function (): void {
    $persona = actingAsRolInicial('Administración');
    $tramite = Bajas::enviada(1);
    $papel = fn (string $contenido) => app(PapelesDelTramite::class)->guardar(1, 'formulario_baja_firmado', $contenido, 'application/pdf', 'formulario.pdf', actorDePrueba());
    $papel('%PDF-primero');
    $reemplazo = $papel('%PDF-reemplazo');
    $this->travelTo(CarbonImmutable::parse('2026-12-14 09:00', 'America/Argentina/Buenos_Aires'));
    $this->artisan('tramites:detectar-reiterativos');

    ($this->accion)($tramite, 'reenviar')->assertConflict()->assertJsonPath('errors.confirmacion.tipo', 'confirmar_reenvio');
    ($this->accion)($tramite, 'reenviar', ['confirmar' => true])->assertOk()->assertJsonPath('data.reenvios', 1)->assertJsonPath('data.reenvio_propuesto', false);
    ($this->accion)($tramite, 'reenviar', ['confirmar' => true])->assertOk()->assertJsonPath('data.reenvios', 1);

    $reenvio = ReenvioTramite::query()->sole();
    expect($reenvio->documento_caso_id)->toBe($reemplazo->documentoId)->and($reenvio->confirmado_por)->toBe($persona->id);

    $this->artisan('tramites:detectar-reiterativos');
    expect(ReenvioTramite::query()->count())->toBe(1);
    $this->travel(12)->days();
    $this->artisan('tramites:detectar-reiterativos');
    expect(ReenvioTramite::query()->count())->toBe(2);
});

it('no se reenvía lo que no espera la aprobación', function (): void {
    actingAsRolInicial('Administración');

    ($this->accion)(Bajas::armando(1), 'reenviar', ['confirmar' => true])->assertUnprocessable()->assertJsonPath('errors.regla', 'tramite_no_espera_aprobacion');
    ($this->accion)(Bajas::finalizada(2), 'reenviar', ['confirmar' => true])->assertUnprocessable();
});

it('un vendedor pide un trámite urgente, administración se entera y él recibe la respuesta', function (): void {
    $administracion = actingAsRolInicial('Administración');
    $tramite = Bajas::enviada(1);
    Bajas::enviada(2);
    $vendedor = actingAsRolInicial('Vendedor');
    $pedir = fn () => $this->postJson('/api/v1/tramites/pedidos-urgentes', ['rp' => casoConId(1)->rp, 'motivo' => 'Cliente esperando'])->assertCreated()->json('data.uuid');

    expect($pedir())->toBe($pedir())->and(($this->avisos)('tramite_urgente'))->toBe(1);

    $this->actingAs($administracion);
    $this->getJson('/api/v1/tramites/bandeja?cola=esperando_aprobacion')->assertJsonPath('data.0.vehiculo.caso_uuid', casoConId(1)->uuid)->assertJsonPath('data.0.urgente', true);
    ($this->accion)($tramite, 'finalizar')->assertOk();

    $respuesta = Aviso::query()->where('tipo', 'respuesta_tramite_urgente')->sole();
    expect($respuesta->destinatarios()->pluck('user_id')->all())->toBe([$vendedor->id])->and(PedidoUrgente::query()->sole()->resuelto_at)->not->toBeNull();
});

it('no se puede pedir urgente lo que no tiene trámite o ya está', function (): void {
    casoConId(5, tipoCaso: 'baja_04c');
    Bajas::finalizada(6);
    actingAsRolInicial('Vendedor');
    $pedir = fn (int $rp) => $this->postJson('/api/v1/tramites/pedidos-urgentes', ['rp' => $rp])->assertUnprocessable()->json('errors.regla');

    expect($pedir((int) casoConId(5)->rp))->toBe('caso_sin_tramite')->and($pedir((int) casoConId(6)->rp))->toBe('tramite_ya_finalizado')->and($pedir(987654))->toBe('rp_inexistente');
});

it('avisa si falta el anexo firmado por el ingeniero antes de presentar, y deja seguir si se confirma', function (): void {
    actingAsRolInicial('Administración');
    $barra = PiezaCatalogo::factory()->create(['requiere_ingeniero' => true]);
    $tramite = Bajas::armando(1, piezas: [$barra]);
    $otro = Bajas::armando(2, piezas: [$barra]);

    ($this->accion)($tramite, 'anexo-ingeniero')->assertOk()->assertJsonPath('data.ingeniero.hace_falta', true)->assertJsonPath('data.ingeniero.anexo_desactualizado', false);
    expect($tramite->refresh()->anexo_ingeniero_emitido_at)->not->toBeNull();
    ($this->accion)($tramite, 'congelar-lista')->assertConflict()->assertJsonPath('errors.confirmacion.tipo', 'falta_anexo_ingeniero');
    ($this->accion)($otro, 'congelar-lista', ['confirmar' => true])->assertOk();

    foreach (['informe_ingeniero', 'constancia_ingeniero'] as $tipo) {
        app(PapelesDelTramite::class)->guardar(1, $tipo, "%PDF-{$tipo}", 'application/pdf', "{$tipo}.pdf", actorDePrueba());
    }
    ($this->accion)($tramite, 'congelar-lista')->assertOk()->assertJsonPath('data.ingeniero.completa', true);
});

it('sin piezas con asterisco no hay anexo que emitir ni aviso', function (): void {
    actingAsRolInicial('Administración');
    $tramite = Bajas::armando(1, piezas: [PiezaCatalogo::factory()->create()]);

    ($this->accion)($tramite, 'anexo-ingeniero')->assertUnprocessable()->assertJsonPath('errors.regla', 'sin_piezas_de_ingeniero');
    ($this->accion)($tramite, 'congelar-lista')->assertOk();
});

it('quien no gestiona trámites no mueve nada', function (): void {
    $tramite = Bajas::enviada(1);
    actingAsRolInicial('Vendedor');

    $this->getJson('/api/v1/tramites/bandeja?cola=por_enviar')->assertForbidden();
    ($this->accion)($tramite, 'reenviar', ['confirmar' => true])->assertForbidden();
    $this->putJson("/api/v1/tramites/{$tramite->uuid}/fecha-fin", ['fecha' => '2026-11-01'])->assertForbidden();
});
