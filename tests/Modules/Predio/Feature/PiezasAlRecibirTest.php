<?php

declare(strict_types=1);

use App\Modules\Casos\Application\Actions\CompletePorIdentificarAction;
use App\Modules\Casos\Contracts\PiezaPedidaData;
use App\Modules\Casos\Domain\Models\Caso;
use App\Modules\Predio\Domain\Models\Recepcion;
use App\Modules\Stock\Domain\Enums\ConfirmacionPieza;
use App\Modules\Stock\Domain\Models\Pieza;
use App\Modules\Tramites\Domain\Models\PiezaCatalogo;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\Modules\Tramites\Support\TramiteDeCasoFalso;

beforeEach(function (): void {
    sembrarBase();
    $this->withHeaders(['Origin' => ORIGEN_SPA, 'Referer' => ORIGEN_SPA.'/']);
    TramiteDeCasoFalso::instalar();
    rpDesdeElRangoDePrueba();
    $this->sector = sectorDePrueba(tope: 5);
    [$this->capot, $this->puerta, $this->cubierta] = PiezaCatalogo::factory()->count(3)->create()->all();
    $this->pedir = function (int $casoId): void {
        pedirPieza($casoId, $this->capot->uuid);
        pedirPieza($casoId, $this->puerta->uuid);
        pedirPieza($casoId, $this->cubierta->uuid, recuperable: false);
    };
    $this->recibir = fn (string $casoUuid, array $cambios = []) => $this->postJson('/api/v1/predio/recepciones', $cambios + [
        'uuid' => Str::uuid7()->toString(), 'caso_uuid' => $casoUuid, 'sector_uuid' => $this->sector->uuid,
    ]);
    $this->enStock = fn (PiezaCatalogo $pieza): array => Pieza::query()->where('pieza_catalogo_id', $pieza->id)->get()
        ->map(fn (Pieza $p): string => $p->confirmacion->value)->all();
});

it('la pantalla da por presentes las piezas que eligió administración, con y sin documentación', function (): void {
    $caso = casoConId(1, rp: 99001);
    ($this->pedir)(1);
    actingAsRolInicial('Predio');

    $this->getJson("/api/v1/predio/vehiculos/{$caso->uuid}/piezas")->assertOk()->assertJsonCount(3, 'data')
        ->assertJsonFragment(['uuid' => $this->capot->uuid, 'descripcion' => $this->capot->descripcion, 'con_documentacion' => true])
        ->assertJsonFragment(['uuid' => $this->cubierta->uuid, 'descripcion' => $this->cubierta->descripcion, 'con_documentacion' => false]);
});

it('al darlo por recibido las piezas quedan en el stock: lo que no se marcó, sugerido', function (): void {
    $caso = casoConId(1, rp: 99001);
    ($this->pedir)(1);
    actingAsRolInicial('Predio');

    ($this->recibir)($caso->uuid)->assertCreated();

    $piezas = Pieza::query()->where('caso_id', 1)->get();
    expect($piezas)->toHaveCount(3)
        ->and($piezas->every(fn (Pieza $p): bool => $p->rp === 99001 && $p->confirmacion === ConfirmacionPieza::Sugerida))->toBeTrue()
        ->and($piezas->where('con_documentacion', false)->pluck('pieza_catalogo_id')->all())->toBe([$this->cubierta->id]);
});

it('lo que falta queda descartado con su motivo, lo que vio queda confirmado y de las cubiertas entran las que llegaron', function (): void {
    $caso = casoConId(1, rp: 99001);
    ($this->pedir)(1);
    $persona = actingAsRolInicial('Predio');

    ($this->recibir)($caso->uuid, [
        'diferencias' => [
            ['pieza_uuid' => $this->capot->uuid, 'tipo' => 'rota', 'comentario' => 'golpe en el traslado'],
            ['pieza_uuid' => $this->cubierta->uuid, 'tipo' => 'falta', 'cantidad' => 3, 'quedan' => 2],
        ],
        'piezas_confirmadas' => [$this->puerta->uuid],
    ])->assertCreated();

    expect(($this->enStock)($this->capot))->toBe(['descartada'])
        ->and(($this->enStock)($this->puerta))->toBe(['confirmada'])
        ->and(($this->enStock)($this->cubierta))->toBe(['confirmada', 'confirmada'])
        ->and(Pieza::query()->where('pieza_catalogo_id', $this->capot->id)->sole()->historial()->sole()->motivo)
        ->toBe('Estaba rota al recibir el vehículo: golpe en el traslado')
        ->and(Pieza::query()->where('pieza_catalogo_id', $this->puerta->id)->sole()->confirmada_por)->toBe($persona->id)
        ->and(DB::table('recepciones_diferencias')->count())->toBe(2);
});

it('un 08 se recibe sin proponer ni cargar piezas', function (): void {
    $caso = casoConId(1, rp: 99001, tipoCaso: 'formulario_08');
    ($this->pedir)(1);
    actingAsRolInicial('Predio');

    $this->getJson("/api/v1/predio/vehiculos/{$caso->uuid}/piezas")->assertOk()->assertJsonCount(0, 'data');
    ($this->recibir)($caso->uuid)->assertCreated();
    expect(Pieza::query()->count())->toBe(0);
});

it('el reenvío de la recepción no carga las piezas dos veces', function (): void {
    $caso = casoConId(1, rp: 99001);
    ($this->pedir)(1);
    actingAsRolInicial('Predio');
    $uuid = ['uuid' => Str::uuid7()->toString()];

    ($this->recibir)($caso->uuid, $uuid)->assertCreated();
    ($this->recibir)($caso->uuid, $uuid)->assertOk();
    expect(Pieza::query()->count())->toBe(3);
});

it('una pieza que no está en el catálogo frena la recepción entera', function (): void {
    $caso = casoConId(1, rp: 99001);
    ($this->pedir)(1);
    actingAsRolInicial('Predio');

    ($this->recibir)($caso->uuid, ['diferencias' => [['pieza_uuid' => Str::uuid7()->toString(), 'tipo' => 'falta']]])
        ->assertUnprocessable()->assertJsonPath('errors.regla', 'pieza_desconocida');
    expect(Recepcion::query()->count())->toBe(0)->and(Pieza::query()->count())->toBe(0);
});

it('un vehículo sin cargar se registra igual, ubicado, sin piezas y con aviso solo a administración', function (): void {
    $administracion = usuarioConRolInicial('Administración');
    $vendedor = usuarioConRolInicial('Vendedor');
    actingAsRolInicial('Predio');
    $envio = ['uuid' => Str::uuid7()->toString(), 'sector_uuid' => $this->sector->uuid, 'dominio' => 'zz-999 zz', 'comentario' => 'Bajó de la batea'];

    $this->postJson('/api/v1/predio/vehiculos-por-identificar', $envio)->assertCreated()
        ->assertJsonPath('data.por_identificar', true)
        ->assertJsonPath('data.apto', false)
        ->assertJsonPath('data.ubicacion', 'La Loma · A-1');
    $this->postJson('/api/v1/predio/vehiculos-por-identificar', $envio)->assertOk();

    expect(Recepcion::query()->count())->toBe(1)
        ->and(Pieza::query()->count())->toBe(0)
        ->and(DB::table('avisos')->where('tipo', 'vehiculo_por_identificar')->count())->toBe(1);

    $this->actingAs($administracion)->getJson('/api/v1/avisos')->assertOk()->assertJsonCount(1, 'data');
    $this->actingAs($vendedor)->getJson('/api/v1/avisos')->assertOk()->assertJsonCount(0, 'data');
});

it('cuando administración lo completa conserva lo registrado, deja de estar sin identificar y carga sus piezas una vez', function (): void {
    actingAsWithPermissions(['predio.recibir', 'predio.ubicar', 'predio.planificar']);
    $this->postJson('/api/v1/predio/vehiculos-por-identificar', [
        'uuid' => Str::uuid7()->toString(), 'sector_uuid' => $this->sector->uuid, 'dominio' => 'ZZ999ZZ', 'comentario' => 'Bajó de la batea',
    ])->assertCreated();
    $this->getJson('/api/v1/predio/ocupacion')->assertJsonPath('data.resumen.sin_identificar', 1);
    $recepcion = Recepcion::query()->sole();

    $caso = Caso::query()->findOrFail($recepcion->caso_id);
    app(CompletePorIdentificarAction::class)->execute($caso->uuid, fichaDePrueba(piezas: [
        new PiezaPedidaData($this->capot->uuid, true),
        new PiezaPedidaData($this->puerta->uuid, true),
        new PiezaPedidaData($this->cubierta->uuid, false),
    ]), actorDePrueba());

    $this->getJson('/api/v1/predio/ocupacion')->assertJsonPath('data.resumen.sin_identificar', 0);
    expect($recepcion->fresh()?->comentario)->toBe('Bajó de la batea')
        ->and(Pieza::query()->where('rp', RP_DE_PRUEBA)->count())->toBe(3);
});

it('registrar un vehículo sin cargar pide los permisos del receptor', function (): void {
    actingAsRolInicial('Vendedor');

    $this->postJson('/api/v1/predio/vehiculos-por-identificar', ['uuid' => Str::uuid7()->toString(), 'sector_uuid' => $this->sector->uuid])->assertForbidden();
});

it('el motor del 04CAM ya está en el stock desde el alta: si el receptor marca que falta, queda descartado con su motivo', function (array $marca, string $confirmacion, ?string $motivo): void {
    actingAsRolInicial('Administración');
    $caso = $this->postJson('/api/v1/casos', ['tipo_caso' => 'baja_04cam', 'vehiculo' => ['dominio' => 'ZZ999ZZ', 'anio' => 2019]])->assertCreated()->json('data.uuid');
    $motor = PiezaCatalogo::query()->where('codigo_oficial', '0200')->sole();
    expect(($this->enStock)($motor))->toBe(['sugerida']);
    actingAsRolInicial('Predio');

    $this->getJson("/api/v1/predio/vehiculos/{$caso}/piezas")->assertOk()->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.uuid', $motor->uuid)->assertJsonPath('data.0.con_documentacion', true);
    ($this->recibir)($caso, match ($marca) {
        ['falta'] => ['diferencias' => [['pieza_uuid' => $motor->uuid, 'tipo' => 'falta', 'comentario' => 'vino sin motor']]],
        ['vista'] => ['piezas_confirmadas' => [$motor->uuid]],
        default => [],
    })->assertCreated();

    expect(($this->enStock)($motor))->toBe([$confirmacion])
        ->and(Pieza::query()->sole()->historial()->where('hacia', $confirmacion)->orderByDesc('id')->first()?->motivo)->toBe($motivo);
})->with([
    'falta' => [['falta'], 'descartada', 'Faltaba al recibir el vehículo: vino sin motor'],
    'está' => [['vista'], 'confirmada', null],
    'sin marcar' => [[], 'sugerida', null],
]);
