<?php

declare(strict_types=1);

use App\Modules\Avisos\Contracts\AvisadorDeTramitadores;
use App\Modules\Avisos\Contracts\AvisoParaTramitadores;
use App\Modules\Avisos\Contracts\RegistroMensajesPreseteados;
use App\Modules\Avisos\Contracts\SujetoDelAviso;
use App\Modules\Avisos\Domain\Models\Aviso;
use App\Modules\Avisos\Domain\Models\AvisoDestinatario;
use App\Modules\Avisos\Domain\Models\PlantillaAviso;
use App\Modules\Avisos\Infrastructure\Mail\AvisoMail;
use Illuminate\Support\Facades\Mail;
use Tests\Modules\Avisos\Support\DirectorioTramitadoresFalso;

const CASO_DE_PRUEBA = '0193f5a2-0000-7000-8000-0000000000aa';

beforeEach(function (): void {
    sembrarBase();
    Mail::fake();
    DirectorioTramitadoresFalso::instalar();
    $this->withHeaders(['Origin' => ORIGEN_SPA, 'Referer' => ORIGEN_SPA.'/']);

    $registro = app(RegistroMensajesPreseteados::class);
    $registro->registrarMensajePreseteado('Vehículo retirado', 'El vehículo RP {rp} ({dominio}) fue retirado.');
    $registro->registrarMensajePreseteado('Documentación recibida', 'Recibimos la documentación del RP {rp}.');
});

function avisarTramitadores(int $compania, string $tipo = 'vehiculo_retirado', string $clave = 'vehiculo_retirado:caso:aa'): ?string
{
    return app(AvisadorDeTramitadores::class)->avisarATramitadores(new AvisoParaTramitadores(
        $compania, $tipo, ['rp' => 1234, 'dominio' => 'ZZ001ZZ'], $clave, new SujetoDelAviso('caso', CASO_DE_PRUEBA),
    ));
}

function configurarCompania(int $compania, array $grilla): Illuminate\Testing\TestResponse
{
    $filas = [];
    foreach ($grilla as $id => $avisos) {
        $filas[] = ['id' => $id, 'avisos' => $avisos];
    }

    return test()->putJson("/api/v1/avisos/companias/{$compania}/tramitadores", ['tramitadores' => $filas]);
}

it('por compañía se configura a quién le llega cada aviso: una a tres personas con todos, otra a una con algunos', function (): void {
    actingAsWithPermissions(['casos.companias']);
    $todos = ['vehiculo_retirado', 'documentacion_recibida'];
    configurarCompania(1, [11 => $todos, 12 => $todos, 13 => $todos])->assertOk();
    configurarCompania(2, [21 => ['documentacion_recibida']])->assertOk();

    $this->getJson('/api/v1/avisos/companias/1/tramitadores')
        ->assertOk()
        ->assertJsonPath('data.tramitadores.0.avisos', ['documentacion_recibida', 'vehiculo_retirado'])
        ->assertJsonPath('data.avisos_disponibles.1.nombre', 'Vehículo retirado');

    avisarTramitadores(1);
    avisarTramitadores(2, clave: 'vehiculo_retirado:caso:bb');

    Mail::assertQueuedCount(3);
    expect(AvisoDestinatario::query()->where('compania_id', 1)->pluck('email')->sort()->values()->all())
        ->toBe(['dos@e2e.test', 'tres@e2e.test', 'uno@e2e.test'])
        ->and(AvisoDestinatario::query()->where('compania_id', 2)->exists())->toBeFalse();
});

it('el correo sale con el texto ya armado de la plantilla', function (): void {
    actingAsWithPermissions(['casos.companias']);
    configurarCompania(1, [11 => ['vehiculo_retirado']]);

    avisarTramitadores(1);

    Mail::assertQueued(AvisoMail::class, fn (AvisoMail $m): bool => $m->hasTo('uno@e2e.test')
        && $m->asunto === 'Vehículo retirado'
        && $m->cuerpo === 'El vehículo RP 1234 (ZZ001ZZ) fue retirado.'
        && ! $m->esDeLaPersona);
});

it('cada envío queda registrado: qué se avisó, a quién y cuándo', function (): void {
    actingAsWithPermissions(['casos.companias']);
    configurarCompania(1, [11 => ['vehiculo_retirado'], 12 => ['vehiculo_retirado']]);
    avisarTramitadores(1);

    $this->getJson('/api/v1/avisos/companias/1/envios?sujeto_uuid='.CASO_DE_PRUEBA)
        ->assertOk()
        ->assertJsonPath('meta.total', 2)
        ->assertJsonPath('data.0.asunto', 'Vehículo retirado')
        ->assertJsonPath('data.0.cuerpo', 'El vehículo RP 1234 (ZZ001ZZ) fue retirado.')
        ->assertJsonPath('data.0.estado', 'pendiente')
        ->assertJsonPath('data.0.sujeto.uuid', CASO_DE_PRUEBA)
        ->assertJsonStructure(['data' => [['email', 'tramitador_id', 'creado_at', 'enviado_at']]]);
});

it('el mismo avance avisado dos veces sale una sola vez', function (): void {
    actingAsWithPermissions(['casos.companias']);
    configurarCompania(1, [11 => ['vehiculo_retirado']]);

    expect(avisarTramitadores(1))->toBe(avisarTramitadores(1));
    Mail::assertQueuedCount(1);
    expect(Aviso::query()->count())->toBe(1);
});

it('no le sale a un tramitador inactivo ni a una compañía que no eligió ese aviso', function (): void {
    actingAsWithPermissions(['casos.companias']);
    configurarCompania(2, [21 => ['documentacion_recibida'], 22 => ['vehiculo_retirado']]);

    expect(avisarTramitadores(2))->toBeNull();
    Mail::assertNothingQueued();
});

it('un aviso con la plantilla desactivada no sale', function (): void {
    actingAsWithPermissions(['casos.companias']);
    configurarCompania(1, [11 => ['vehiculo_retirado']]);
    PlantillaAviso::query()->where('tipo_aviso', 'vehiculo_retirado')->update(['activo' => false]);

    expect(avisarTramitadores(1))->toBeNull();
    Mail::assertNothingQueued();
});

it('no se puede configurar el tramitador de otra compañía', function (): void {
    actingAsWithPermissions(['casos.companias']);

    configurarCompania(1, [21 => ['vehiculo_retirado']])
        ->assertUnprocessable()
        ->assertJsonPath('errors.regla', 'tramitador_de_otra_compania');
});

it('no se puede elegir un aviso que no tiene texto cargado', function (): void {
    actingAsWithPermissions(['casos.companias']);

    configurarCompania(1, [11 => ['aviso_inventado']])
        ->assertUnprocessable()
        ->assertJsonPath('errors.regla', 'aviso_sin_texto');
});

it('guardar la grilla reemplaza la configuración anterior de la compañía', function (): void {
    actingAsWithPermissions(['casos.companias']);
    configurarCompania(1, [11 => ['vehiculo_retirado'], 12 => ['vehiculo_retirado']]);
    configurarCompania(1, [12 => []]);

    expect(avisarTramitadores(1))->toBeNull();
});

it('sin el permiso de compañías no se ve ni se cambia la configuración', function (): void {
    actingAsWithPermissions(['casos.ver']);

    $this->getJson('/api/v1/avisos/companias/1/tramitadores')->assertForbidden();
    configurarCompania(1, [11 => ['vehiculo_retirado']])->assertForbidden();
    $this->getJson('/api/v1/avisos/companias/1/envios')->assertForbidden();
});
