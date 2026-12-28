<?php

declare(strict_types=1);

use App\Modules\Casos\Contracts\RegistrarCasoPorIdentificar;
use App\Modules\Casos\Domain\Models\Caso;
use App\Modules\Casos\Domain\Models\Marca;
use App\Modules\Casos\Domain\Models\Modelo;
use App\Shared\Borradores\Borrador;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

beforeEach(function (): void {
    sembrarBase();
    rpDesdeElRangoDePrueba();
});

/** @return array<string, mixed> */
function altaDePrueba(array $cambios = []): array
{
    return array_replace_recursive(['tipo_caso' => 'baja_04d', 'vehiculo' => ['dominio' => 'ZZ 999 ZZ', 'anio' => 2019]], $cambios);
}

it('administración da de alta el caso: toma el RP propuesto y guarda toda la ficha', function (): void {
    $persona = actingAsRolInicial('Administración');
    $compania = companiaDePrueba();
    $tramitador = tramitadorDePrueba($compania);
    $marca = Marca::query()->create(['nombre' => 'Marca Ficticia']);
    $modelo = Modelo::query()->create(['marca_id' => $marca->id, 'nombre' => 'Modelo X']);
    $pieza = (string) DB::table('piezas_catalogo')->value('uuid');
    Borrador::query()->create(['user_id' => $persona->id, 'tipo' => 'alta_caso', 'clave' => 'nuevo', 'payload' => [], 'version' => 1]);

    $this->getJson('/api/v1/casos/rp-propuesto')->assertOk()->assertJsonPath('data.rp', RP_DE_PRUEBA);

    $this->postJson('/api/v1/casos', altaDePrueba([
        'compania' => $compania->uuid, 'tramitador' => $tramitador->uuid, 'numero_siniestro' => 'SIN-E2E-0001', 'borrador' => 'nuevo',
        'vehiculo' => ['marca_id' => $marca->id, 'modelo_id' => $modelo->id, 'tiene_gnc' => true, 'numero_motor' => 'MOTOR-E2E', 'numero_chasis' => 'CHASIS-E2E'],
        'formularios' => [['parte' => 'vehiculo', 'numero_certificado_baja' => 'CERT-E2E', 'numero_control' => 'CTRL-E2E']],
        'piezas_pedidas' => [['pieza' => $pieza, 'recuperable' => true]],
    ]))->assertCreated()
        ->assertJsonPath('data.rp', RP_DE_PRUEBA)
        ->assertJsonPath('data.estado.valor', 'activo')
        ->assertJsonPath('data.vehiculo.dominio', 'ZZ999ZZ')
        ->assertJsonPath('data.vehiculo.modelo.nombre', 'Modelo X')
        ->assertJsonPath('data.vehiculo.tiene_gnc', true)
        ->assertJsonPath('data.clasificacion_normativa.etiqueta', 'Artículo 20 BIS')
        ->assertJsonPath('data.formularios.0.numero_certificado_baja', 'CERT-E2E')
        ->assertJsonPath('data.piezas_pedidas.0.pieza', $pieza)
        ->assertJsonPath('data.tramitador.nombre', 'Tramitador Ficticio');

    expect(Borrador::query()->count())->toBe(0);
});

it('al dar de alta se piden las recuperables y las no recuperables que conviene stockear', function (): void {
    actingAsRolInicial('Administración');
    [$recuperable, $noRecuperable] = DB::table('piezas_catalogo')->orderBy('id')->limit(2)->pluck('uuid')->all();

    $pedidas = $this->postJson('/api/v1/casos', altaDePrueba(['piezas_pedidas' => [
        ['pieza' => $recuperable, 'recuperable' => true], ['pieza' => $noRecuperable, 'recuperable' => false],
    ]]))->assertCreated()->json('data.piezas_pedidas');

    expect(array_column($pedidas, 'recuperable', 'pieza'))->toBe([$recuperable => true, $noRecuperable => false]);
});

it('un 04CAM guarda sus dos formularios y se sabe cuál es cuál; un 04D no lleva formulario de motor', function (): void {
    actingAsRolInicial('Administración');
    $dos = [['parte' => 'chasis', 'numero_formulario' => 'F-CH-1'], ['parte' => 'motor', 'numero_formulario' => 'F-MO-1']];

    $formularios = $this->postJson('/api/v1/casos', altaDePrueba(['tipo_caso' => 'baja_04cam', 'formularios' => $dos]))->assertCreated()->json('data.formularios');
    expect(array_column($formularios, 'numero_formulario', 'parte'))->toEqual(['chasis' => 'F-CH-1', 'motor' => 'F-MO-1']);

    $this->postJson('/api/v1/casos', altaDePrueba(['formularios' => [$dos[1]]]))->assertUnprocessable()->assertJsonPath('errors.regla', 'caso_formulario_no_corresponde');
    expect(Caso::query()->count())->toBe(1);
});

it('el 08 pide su variante, y los demás no la llevan', function (): void {
    actingAsRolInicial('Administración');

    $this->postJson('/api/v1/casos', altaDePrueba(['tipo_caso' => 'formulario_08']))->assertUnprocessable()->assertJsonPath('errors.regla', 'caso_08_sin_variante');
    $this->postJson('/api/v1/casos', altaDePrueba(['variante_08' => 'recupero_robo']))->assertUnprocessable()->assertJsonPath('errors.regla', 'caso_variante_solo_08');
    $this->postJson('/api/v1/casos', altaDePrueba(['tipo_caso' => 'formulario_08', 'variante_08' => 'pago_diferencia']))->assertCreated();
});

it('el tramitador tiene que ser de la compañía elegida y el modelo, de la marca', function (): void {
    actingAsRolInicial('Administración');
    $ajeno = tramitadorDePrueba(companiaDePrueba('Otra SA'));
    [$marca, $otra] = [Marca::query()->create(['nombre' => 'M1']), Marca::query()->create(['nombre' => 'M2'])];
    $modelo = Modelo::query()->create(['marca_id' => $marca->id, 'nombre' => 'X']);

    $this->postJson('/api/v1/casos', altaDePrueba(['compania' => companiaDePrueba()->uuid, 'tramitador' => $ajeno->uuid]))
        ->assertUnprocessable()->assertJsonPath('errors.regla', 'caso_tramitador_invalido');
    $this->postJson('/api/v1/casos', altaDePrueba(['vehiculo' => ['marca_id' => $otra->id, 'modelo_id' => $modelo->id]]))
        ->assertUnprocessable()->assertJsonPath('errors.regla', 'caso_modelo_de_otra_marca');
});

it('sin tipo de caso ni forma de identificar el vehículo no hay alta', function (): void {
    actingAsRolInicial('Administración');

    $this->postJson('/api/v1/casos', ['vehiculo' => ['anio' => 2019]])->assertUnprocessable()
        ->assertJsonStructure(['errors' => ['tipo_caso', 'vehiculo.dominio']]);
});

it('completa el alta del que llegó sin estar cargado y recién ahí le da el RP', function (): void {
    $uuid = (string) Str::uuid();
    app(RegistrarCasoPorIdentificar::class)->registrar($uuid, 'ZZ999ZZ', 'Vino en la batea', null);
    actingAsRolInicial('Administración');

    $this->getJson("/api/v1/casos/{$uuid}")->assertOk()->assertJsonPath('data.rp', null)->assertJsonPath('data.estado.valor', 'por_identificar');
    $this->putJson("/api/v1/casos/{$uuid}", altaDePrueba())->assertUnprocessable()->assertJsonPath('errors.regla', 'caso_no_editable');
    $this->postJson("/api/v1/casos/{$uuid}/completar", altaDePrueba())->assertOk()->assertJsonPath('data.rp', RP_DE_PRUEBA);
    $this->postJson("/api/v1/casos/{$uuid}/completar", altaDePrueba())->assertUnprocessable()->assertJsonPath('errors.regla', 'caso_ya_identificado');
});

it('corregir la ficha no cambia ni el RP ni el tipo de caso', function (): void {
    $caso = casoDePrueba();
    actingAsRolInicial('Administración');

    $this->putJson("/api/v1/casos/{$caso->uuid}", altaDePrueba(['vehiculo' => ['anio' => 2020]]))->assertOk()
        ->assertJsonPath('data.vehiculo.anio', 2020)->assertJsonPath('data.rp', RP_DE_PRUEBA);
    $this->putJson("/api/v1/casos/{$caso->uuid}", altaDePrueba(['tipo_caso' => 'ipv']))->assertUnprocessable()->assertJsonPath('errors.regla', 'caso_tipo_no_cambia');
});

it('sin sesión, o con solo ver, no se da de alta ni se corrige', function (): void {
    $caso = casoDePrueba();
    $this->postJson('/api/v1/casos', altaDePrueba())->assertUnauthorized();

    actingAsRolInicial('Solo lectura');
    $this->getJson("/api/v1/casos/{$caso->uuid}")->assertOk();
    $this->getJson('/api/v1/casos/rp-propuesto')->assertOk();
    $this->postJson('/api/v1/casos', altaDePrueba())->assertForbidden();
    $this->putJson("/api/v1/casos/{$caso->uuid}", altaDePrueba())->assertForbidden();
    $this->postJson("/api/v1/casos/{$caso->uuid}/completar", altaDePrueba())->assertForbidden();

    expect(Caso::query()->count())->toBe(1);
});

it('quien decide sobre un caso lee sus listas, pero no las de cargar un vehículo', function (): void {
    actingAsRolInicial('Supervisión y dirección');

    $this->getJson('/api/v1/casos/opciones')->assertOk();
    $this->getJson('/api/v1/casos/marcas/1/modelos')->assertForbidden();
    $this->getJson('/api/v1/casos/rp-propuesto')->assertForbidden();
});

it('la ficha guarda submodelo, color y combustible, y el IPV su número de trámite', function (): void {
    actingAsRolInicial('Administración');
    $color = (int) DB::table('colores')->value('id');
    $combustible = (int) DB::table('combustibles')->value('id');

    $this->postJson('/api/v1/casos', altaDePrueba([
        'tipo_caso' => 'ipv',
        'vehiculo' => ['submodelo' => 'Full', 'color_id' => $color, 'combustible_id' => $combustible],
        'formularios' => [['parte' => 'vehiculo', 'numero_tramite' => 'IPV-E2E-0001']],
    ]))->assertCreated()
        ->assertJsonPath('data.vehiculo.submodelo', 'Full')
        ->assertJsonPath('data.vehiculo.color.id', $color)
        ->assertJsonPath('data.vehiculo.combustible.id', $combustible)
        ->assertJsonPath('data.formularios.0.numero_tramite', 'IPV-E2E-0001');
});
