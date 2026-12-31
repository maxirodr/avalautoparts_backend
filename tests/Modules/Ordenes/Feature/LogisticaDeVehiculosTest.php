<?php

declare(strict_types=1);

use App\Modules\Identidad\Domain\Models\Permiso;
use App\Modules\Identidad\Domain\Models\Rol;
use App\Modules\Ordenes\Domain\Enums\EstadoEnvioADesarme;
use App\Modules\Ordenes\Domain\Enums\EstadoOrden;
use App\Modules\Ordenes\Domain\Enums\EstadoPedidoMovimiento;
use App\Modules\Ordenes\Domain\Models\EnvioADesarme;
use App\Modules\Ordenes\Domain\Models\PedidoMovimiento;
use App\Modules\Stock\Contracts\DesarmeDePiezas;
use App\Modules\Stock\Domain\Enums\TipoEstructura;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\Modules\Ordenes\Support\Mundo;
use Tests\Modules\Stock\Support\Compactables;
use Tests\Modules\Stock\Support\Partidos;

/* E2-CAS-01 · §6.1 «pedidos a las grúas con su estado y su responsable, cuánto le queda por desarmar, y desde ahí se lo manda al desarme de interior o a compactar» · D-289, D-305 · H-LOG-14, H-LOG-22, H-SUP-17. */

beforeEach(function (): void {
    sembrarBase();
    $this->withHeaders(['Origin' => ORIGEN_SPA, 'Referer' => ORIGEN_SPA.'/']);
    Mundo::armar();
    $this->mandar = fn (int $casoId, array $datos = []) => $this->postJson('/api/v1/ordenes/logistica/vehiculos/'.casoConId($casoId)->uuid.'/desarme-interior', $datos);
    $this->ver = fn (int ...$casoIds) => $this->getJson('/api/v1/ordenes/logistica/vehiculos?'.http_build_query(['casos' => array_map(fn (int $id): string => casoConId($id)->uuid, $casoIds)]));
    $this->organiza = fn () => Mundo::como(usuarioConPermisos(['casos.logistica', 'casos.mandar_desarmar']));
});

it('la pantalla de logística ve cuánto le queda por desarmar a cada vehículo y sus pedidos a las grúas con estado y responsable', function (): void {
    Mundo::vehiculoEn(1, 'La Loma');
    Mundo::vehiculoEn(2, 'Parque Industrial');
    [$puesta, $sacada] = [Mundo::pieza(1), Mundo::pieza(1)];
    app(DesarmeDePiezas::class)->desarmada($sacada->uuid, (string) Str::uuid7(), null);
    ($this->organiza)();
    ($this->mandar)(1)->assertOk();
    $grua = Mundo::como(usuarioConPermisos(['ordenes.mover_vehiculo']));
    $this->postJson('/api/v1/ordenes/movimientos/'.PedidoMovimiento::query()->sole()->uuid.'/tomar')->assertOk();
    Mundo::como(usuarioConPermisos(['casos.logistica']));

    ($this->ver)(1, 2)->assertOk()->assertJsonCount(2, 'data')
        ->assertJsonPath('data.0.rp', 95001)
        ->assertJsonPath('data.0.desarme', ['cargadas' => 2, 'le_quedan' => 1, 'ya_salieron' => 1, 'porcentaje' => 50])
        ->assertJsonPath('data.0.unidades.0.donde_esta', 'La Loma · T-1')
        ->assertJsonPath('data.0.unidades.0.se_desarma_el_interior_ahi', false)
        ->assertJsonPath('data.0.unidades.0.pedidos_a_las_gruas.0.estado', 'tomado')
        ->assertJsonPath('data.0.unidades.0.pedidos_a_las_gruas.0.area', 'interior')
        ->assertJsonPath('data.0.unidades.0.pedidos_a_las_gruas.0.responsable.uuid', $grua->uuid)
        ->assertJsonPath('data.0.unidades.0.envio_a_desarme.estado', 'pendiente')
        ->assertJsonPath('data.0.unidades.0.se_puede_mandar_a_desarmar', false)
        ->assertJsonPath('data.1.desarme', null)
        ->assertJsonPath('data.1.unidades.0.se_desarma_el_interior_ahi', true)
        ->assertJsonPath('data.1.unidades.0.pedidos_a_las_gruas', []);
    expect($puesta->refresh()->situacion->value)->toBe('puesta');
});

it('mandarlo al desarme de interior genera el pedido a las grúas cuando el vehículo no está donde se hace', function (): void {
    $chofer = usuarioConRolInicial('Depósito y logística');
    Mundo::vehiculoEn(1, 'La Loma');
    $quien = ($this->organiza)();

    ($this->mandar)(1, ['nota' => 'Terminarlo esta semana'])->assertOk()
        ->assertJsonPath('data.unidades.0.envio_a_desarme.estado', 'pendiente')
        ->assertJsonPath('data.unidades.0.envio_a_desarme.mandado_por.uuid', $quien->uuid)
        ->assertJsonPath('data.unidades.0.pedidos_a_las_gruas.0.estado', 'pendiente');

    $pedido = PedidoMovimiento::query()->sole();
    expect($pedido->area->value)->toBe('interior')->and($pedido->origen_ubicacion_id)->toBe(ubicacion('La Loma')->id)
        ->and(EnvioADesarme::query()->sole()->nota)->toBe('Terminarlo esta semana')
        ->and(Mundo::recibieron('pedido_movimiento'))->toContain($chofer->id);
    // La cola de las grúas la mira quien mueve los vehículos.
    Mundo::como($chofer, 'La Loma');
    $this->getJson('/api/v1/ordenes/movimientos')->assertOk()->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.mandado_a_desarmar', true)->assertJsonPath('data.0.ordenes_esperando', 0);
});

it('si el vehículo ya está donde se hace el desarme de interior no se pide ninguna grúa', function (): void {
    Mundo::vehiculoEn(1, 'Parque Industrial');
    ($this->organiza)();

    ($this->mandar)(1)->assertOk()->assertJsonPath('data.unidades.0.envio_a_desarme.estado', 'cumplido');

    expect(PedidoMovimiento::query()->count())->toBe(0);
});

it('mandarlo dos veces deja un solo envío y un solo pedido a las grúas', function (): void {
    Mundo::vehiculoEn(1, 'La Loma');
    ($this->organiza)();

    ($this->mandar)(1)->assertOk();
    ($this->mandar)(1)->assertOk();

    expect(EnvioADesarme::query()->count())->toBe(1)->and(PedidoMovimiento::query()->count())->toBe(1);
});

it('el pedido es el mismo que ya esperaba una orden: uno solo por vehículo y destino', function (): void {
    Mundo::vehiculoEn(1, 'La Loma');
    $orden = Mundo::ordenPedida(Mundo::pieza(1, codigo: Mundo::CAJA_DE_VELOCIDADES));
    ($this->organiza)();

    ($this->mandar)(1)->assertOk();

    expect($orden->refresh()->estado)->toBe(EstadoOrden::EsperandoAuto)->and(PedidoMovimiento::query()->count())->toBe(1);
});

it('cuando el vehículo llega adonde se hace el desarme de interior el envío queda cumplido y el pedido se cierra solo', function (): void {
    Mundo::vehiculoEn(1, 'La Loma');
    ($this->organiza)();
    ($this->mandar)(1)->assertOk();

    Mundo::vehiculoEn(1, 'Garrafas');
    expect(EnvioADesarme::query()->sole()->estado)->toBe(EstadoEnvioADesarme::Pendiente)
        ->and(PedidoMovimiento::query()->sole()->estado)->toBe(EstadoPedidoMovimiento::Pendiente);

    Mundo::vehiculoEn(1, 'Parque Industrial');
    $envio = EnvioADesarme::query()->sole();
    expect($envio->estado)->toBe(EstadoEnvioADesarme::Cumplido)->and($envio->destino_ubicacion_id)->toBe(ubicacion('Parque Industrial')->id)
        ->and(PedidoMovimiento::query()->sole()->estado)->toBe(EstadoPedidoMovimiento::Cumplido);
});

it('desde logística también se lo manda a compactar, y entonces ya no hay que llevarlo a desarmar', function (): void {
    Compactables::dadoDeBaja(1);
    Mundo::como(usuarioConPermisos(['casos.logistica', 'casos.mandar_desarmar', 'stock.compactar']));
    ($this->mandar)(1)->assertOk();

    $this->postJson('/api/v1/stock/compactaciones/vehiculos/'.casoConId(1)->uuid, ['desde' => 'logistica', 'confirmada' => true, 'motivo' => 'No vale la pena desarmarlo'])
        ->assertOk()->assertJsonPath('data.estado', 'marcada')->assertJsonPath('data.via', 'logistica');

    expect(EnvioADesarme::query()->sole()->estado)->toBe(EstadoEnvioADesarme::Cancelado)
        ->and(PedidoMovimiento::query()->sole()->estado)->toBe(EstadoPedidoMovimiento::Cancelado);
    ($this->ver)(1)->assertOk()->assertJsonPath('data.0.unidades.0.compactacion', 'marcada')->assertJsonPath('data.0.unidades.0.se_puede_mandar_a_desarmar', false);
    ($this->mandar)(1)->assertUnprocessable()->assertJsonPath('errors.regla', 'vehiculo_para_compactar');
});

it('no se manda a desarmar un vehículo que no se desarma ni uno que no está en ningún lugar', function (Closure $preparar, string $regla): void {
    $preparar();
    ($this->organiza)();

    ($this->mandar)(1)->assertUnprocessable()->assertJsonPath('errors.regla', $regla);

    expect(EnvioADesarme::query()->count())->toBe(0)->and(PedidoMovimiento::query()->count())->toBe(0);
})->with([
    'caso complicado' => [function (): void {
        Mundo::vehiculoEn(1, 'La Loma');
        casoConId(1)->forceFill(['complicado' => true])->save();
    }, 'caso_complicado'],
    '08 que no volvió a la baja' => [function (): void {
        casoConId(1, 95001, tipoCaso: 'formulario_08');
        Mundo::vehiculoEn(1, 'La Loma');
    }, 'no_se_desarma'],
    'sin recibir' => [fn () => casoConId(1, 95001), 'vehiculo_sin_ubicacion'],
]);

it('del vehículo partido se manda una parte, y el pedido a las grúas es por esa parte', function (): void {
    Mundo::vehiculoEn(1, 'La Loma');
    casoConId(1)->vehiculo()->update(['tipo_vehiculo' => 'camioneta']);
    Partidos::partir(1, [Mundo::pieza(1)->uuid]);
    $chasis = Partidos::parte(1, TipoEstructura::Chasis);
    ($this->organiza)();

    ($this->mandar)(1)->assertUnprocessable()->assertJsonPath('errors.regla', 'vehiculo_partido');
    ($this->mandar)(1, ['estructura' => $chasis->uuid])->assertOk()->assertJsonCount(2, 'data.unidades');

    expect(PedidoMovimiento::query()->sole()->estructura_id)->toBe($chasis->id);
    ($this->ver)(1)->assertOk()
        ->assertJsonPath('data.0.partido', true)
        ->assertJsonPath('data.0.unidades.0.parte', 'chasis')->assertJsonPath('data.0.unidades.0.envio_a_desarme.estado', 'pendiente')
        ->assertJsonPath('data.0.unidades.1.parte', 'cabina')->assertJsonPath('data.0.unidades.1.envio_a_desarme', null);
});

it('la base no deja dos envíos esperando para el mismo vehículo', function (): void {
    Mundo::vehiculoEn(1, 'La Loma');
    $fila = fn (): array => ['uuid' => (string) Str::uuid7(), 'caso_id' => 1, 'estado' => 'pendiente', 'origen_ubicacion_id' => ubicacion('La Loma')->id,
        'created_by' => usuarioConPermisos([])->id, 'created_at' => now(), 'updated_at' => now()];
    DB::table('envios_a_desarme')->insert($fila());

    expect(fn () => DB::table('envios_a_desarme')->insert($fila()))->toThrow(QueryException::class);
});

it('cada cosa de la pantalla de logística se abre solo con su casillero', function (array $permisos, array $puede): void {
    Mundo::vehiculoEn(1, 'La Loma');
    Mundo::como(usuarioConPermisos($permisos));
    $caso = casoConId(1)->uuid;

    $respuestas = [
        'vehiculos' => $this->getJson("/api/v1/ordenes/logistica/vehiculos?casos[]={$caso}")->status(),
        'pedidos a las grúas' => $this->getJson('/api/v1/ordenes/movimientos')->status(),
        'más desarmados' => $this->getJson('/api/v1/ordenes/mas-desarmados')->status(),
        'mandar a desarmar' => $this->postJson("/api/v1/ordenes/logistica/vehiculos/{$caso}/desarme-interior")->status(),
    ];

    foreach ($respuestas as $pantalla => $estado) {
        expect($estado)->toBe(in_array($pantalla, $puede, true) ? 200 : 403, $pantalla);
    }
})->with([
    'quien usa la pantalla de logística' => [['casos.logistica'], ['vehiculos', 'más desarmados']],
    'quien manda a desarmar' => [['casos.mandar_desarmar'], ['vehiculos', 'mandar a desarmar']],
    'quien mueve los vehículos' => [['ordenes.mover_vehiculo'], ['pedidos a las grúas']],
    'quien ve todas las órdenes' => [['ordenes.ver_todas'], ['vehiculos', 'pedidos a las grúas', 'más desarmados']],
    'quien solo compacta' => [['stock.compactar'], []],
    'quien vende' => [['ordenes.crear', 'ordenes.ver_propias'], []],
]);

it('de arranque manda a desarmar Supervisión y dirección, y no el rol completo de Depósito y logística', function (): void {
    Mundo::vehiculoEn(1, 'La Loma');
    Mundo::entra('Depósito y logística');
    ($this->ver)(1)->assertOk();
    ($this->mandar)(1)->assertForbidden();

    Mundo::entra('Supervisión y dirección');
    ($this->mandar)(1)->assertOk();
});

it('en una base que ya tiene roles, quien marca para compactar recibe el casillero de mandar a desarmar, una sola vez', function (): void {
    $migrar = fn () => (require base_path('app/Modules/Identidad/Database/Migrations/2026_12_31_120000_let_roles_that_mark_for_compaction_send_vehicles_to_dismantle.php'))->up();
    $quienes = fn (): array => Rol::query()->whereHas('permisos', fn ($q) => $q->where('clave', 'casos.mandar_desarmar'))->orderBy('nombre')->pluck('nombre')->all();
    // Como quedó staging antes de este cambio: ningún rol tiene el casillero.
    Rol::query()->where('nombre', 'Supervisión y dirección')->sole()->permisos()->detach(Permiso::query()->where('clave', 'casos.mandar_desarmar')->sole()->id);
    $persona = usuarioConRolInicial('Supervisión y dirección');
    expect($persona->can('casos.mandar_desarmar'))->toBeFalse();

    $migrar();
    $antes = DB::table('rol_permiso')->count();
    $migrar();

    expect($quienes())->toBe(['Supervisión y dirección'])
        ->and($persona->fresh()->can('casos.mandar_desarmar'))->toBeTrue()
        ->and(DB::table('rol_permiso')->count())->toBe($antes);
});
