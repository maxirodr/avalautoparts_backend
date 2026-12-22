<?php

declare(strict_types=1);

use App\Models\User;
use App\Modules\Avisos\Domain\Models\Aviso;
use App\Modules\Identidad\Contracts\Autorizaciones;
use App\Modules\Identidad\Contracts\AutorizacionResuelta;
use App\Modules\Identidad\Contracts\ManejadorDeAutorizacion;
use App\Modules\Identidad\Contracts\ResultadoDeSolicitud;
use App\Modules\Identidad\Contracts\SolicitudDeAutorizacion;
use App\Modules\Identidad\Contracts\SujetoDeAutorizacion;
use App\Modules\Identidad\Domain\Models\Autorizacion;
use App\Modules\Identidad\Domain\Models\RegistroActividad;
use App\Shared\Auth\Actor;
use App\Shared\Auth\Origen;
use App\Shared\Exceptions\ReglaDeNegocioException;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

const AUTORIZA = 'casos.autorizar_anulacion';

/** Tipo de prueba: al aprobarse le cambia el nombre a la persona. El módulo dueño real pone el suyo. */
class CambioDeNombreDePrueba implements ManejadorDeAutorizacion
{
    /** @var list<AutorizacionResuelta> */
    public static array $aplicadas = [];

    /** @var list<AutorizacionResuelta> */
    public static array $rechazadas = [];

    public static bool $falla = false;

    public function tipo(): string
    {
        return 'prueba_cambio_de_nombre';
    }

    public function nombre(): string
    {
        return 'Cambiar un nombre';
    }

    public function permisoQueAutoriza(): string
    {
        return AUTORIZA;
    }

    public function sePuedeDesactivar(): bool
    {
        return true;
    }

    public function alAprobar(AutorizacionResuelta $autorizacion): void
    {
        User::query()->whereKey($autorizacion->sujeto->id)->update(['name' => $autorizacion->datos['nombre']]);

        if (self::$falla) {
            throw new ReglaDeNegocioException('ya_no_corresponde', 'Esa persona ya cambió.');
        }

        self::$aplicadas[] = $autorizacion;
    }

    public function alRechazar(AutorizacionResuelta $autorizacion): void
    {
        self::$rechazadas[] = $autorizacion;
    }
}

final class AccionObligatoriaDePrueba extends CambioDeNombreDePrueba
{
    public function tipo(): string
    {
        return 'prueba_obligatoria';
    }

    public function sePuedeDesactivar(): bool
    {
        return false;
    }
}

beforeEach(function (): void {
    sembrarBase();
    CambioDeNombreDePrueba::$aplicadas = CambioDeNombreDePrueba::$rechazadas = [];
    CambioDeNombreDePrueba::$falla = false;
    app()->tag([CambioDeNombreDePrueba::class, AccionObligatoriaDePrueba::class], ManejadorDeAutorizacion::TAG);

    $this->sujeto = User::factory()->create(['name' => 'Nombre Viejo']);
    $this->pide = User::factory()->create(['name' => 'Quien Pide']);
    $this->superior = usuarioConPermisos([AUTORIZA], ['name' => 'Quien Autoriza']);
});

function pedirAutorizacion(User $sujeto, User $pide, string $tipo = 'prueba_cambio_de_nombre'): ResultadoDeSolicitud
{
    return app(Autorizaciones::class)->solicitar(new SolicitudDeAutorizacion(
        tipo: $tipo,
        sujeto: new SujetoDeAutorizacion('persona', $sujeto->id, $sujeto->uuid),
        resumen: 'Cambiar el nombre de una persona',
        motivo: 'Estaba mal escrito',
        actor: new Actor($pide, Origen::sistema()),
        datos: ['nombre' => 'Nombre Nuevo'],
    ));
}

/** @return list<int> */
function recibieron(string $tipo): array
{
    return DB::table('avisos_destinatarios')->join('avisos', 'avisos.id', '=', 'aviso_id')
        ->where('tipo', $tipo)->where('canal', 'sistema')->orderBy('user_id')->pluck('user_id')->map(fn ($id): int => (int) $id)->all();
}

it('la acción queda pendiente, no se aplica y avisa solo a quienes pueden autorizarla', function (): void {
    $resultado = pedirAutorizacion($this->sujeto, $this->pide);

    $administradores = User::query()->get()->filter(fn (User $u): bool => $u->can(AUTORIZA))->pluck('id')->sort()->values()->all();
    expect($resultado->aplicada)->toBeFalse()
        ->and($this->sujeto->refresh()->name)->toBe('Nombre Viejo')
        ->and(app(Autorizaciones::class)->pendienteDe('prueba_cambio_de_nombre', 'persona', $this->sujeto->id))->toBe($resultado->autorizacionUuid)
        ->and(recibieron('autorizacion_pedida'))->toBe($administradores)->toContain($this->superior->id)
        ->and(Aviso::query()->where('tipo', 'autorizacion_pedida')->sole()->cuerpo)->toBe('Quien Pide pide: Cambiar el nombre de una persona. Motivo: Estaba mal escrito');
});

it('quien pide no recibe el aviso de su propio pedido aunque pueda autorizar', function (): void {
    pedirAutorizacion($this->sujeto, usuarioConPermisos([AUTORIZA]));

    expect(recibieron('autorizacion_pedida'))->toContain($this->superior->id)->not->toContain(User::query()->max('id'));
});

it('pedir dos veces lo mismo devuelve el pedido que ya está esperando', function (): void {
    $primero = pedirAutorizacion($this->sujeto, $this->pide);
    $segundo = pedirAutorizacion($this->sujeto, $this->superior);

    expect($segundo->autorizacionUuid)->toBe($primero->autorizacionUuid)
        ->and($segundo->yaEstabaPedida)->toBeTrue()
        ->and(Autorizacion::query()->count())->toBe(1)
        ->and(Aviso::query()->where('tipo', 'autorizacion_pedida')->count())->toBe(1);
});

it('la base no admite dos pedidos pendientes iguales aunque entren a la vez', function (): void {
    pedirAutorizacion($this->sujeto, $this->pide);
    $fila = (array) DB::table('autorizaciones')->first();
    unset($fila['id'], $fila['pendiente_clave']);

    DB::table('autorizaciones')->insert([...$fila, 'uuid' => (string) Str::uuid7()]);
})->throws(QueryException::class);

it('al aprobar se aplica la acción una sola vez, queda la huella y se le avisa a quien pidió', function (): void {
    $uuid = pedirAutorizacion($this->sujeto, $this->pide)->autorizacionUuid;

    $this->actingAs($this->superior)->postJson("/api/v1/identidad/autorizaciones/{$uuid}/aprobar")
        ->assertOk()->assertJsonPath('data.estado', 'consumida')->assertJsonPath('data.resuelta_por.nombre', 'Quien Autoriza')
        ->assertJsonPath('data.puede_resolver', false);

    $autorizacion = Autorizacion::query()->sole();
    $aplicada = CambioDeNombreDePrueba::$aplicadas[0];
    $huella = RegistroActividad::query()->where('accion', 'identidad.autorizacion_aprobada')->sole();
    expect($this->sujeto->refresh()->name)->toBe('Nombre Nuevo')
        ->and($autorizacion->consumida_at)->not->toBeNull()
        ->and($aplicada->id)->toBe($autorizacion->id)
        ->and($aplicada->solicitadaPor)->toBe($this->pide->id)
        ->and($aplicada->actor->userId())->toBe($this->superior->id)
        ->and((bool) $huella->excepcion)->toBeTrue()
        ->and($huella->user_id)->toBe($this->superior->id)
        ->and($huella->detalle)->toMatchArray(['solicitada_por' => 'Quien Pide', 'autorizada_por' => 'Quien Autoriza', 'motivo_del_pedido' => 'Estaba mal escrito'])
        ->and(recibieron('autorizacion_resuelta'))->toBe([$this->pide->id]);
});

it('un pedido ya resuelto no se vuelve a aprobar ni a rechazar', function (): void {
    $uuid = pedirAutorizacion($this->sujeto, $this->pide)->autorizacionUuid;
    $this->actingAs($this->superior)->postJson("/api/v1/identidad/autorizaciones/{$uuid}/aprobar")->assertOk();

    $this->postJson("/api/v1/identidad/autorizaciones/{$uuid}/aprobar")->assertUnprocessable()
        ->assertJsonPath('errors.regla', 'autorizacion_ya_resuelta')->assertJsonPath('errors.detalle', 'Este pedido ya lo resolvió Quien Autoriza.');
    $this->postJson("/api/v1/identidad/autorizaciones/{$uuid}/rechazar", ['motivo' => 'Tarde'])->assertUnprocessable();

    expect(CambioDeNombreDePrueba::$aplicadas)->toHaveCount(1)->and(CambioDeNombreDePrueba::$rechazadas)->toBe([]);
});

it('si la acción ya no corresponde, el pedido sigue pendiente y no queda nada a medias', function (): void {
    $uuid = pedirAutorizacion($this->sujeto, $this->pide)->autorizacionUuid;
    CambioDeNombreDePrueba::$falla = true;

    $this->actingAs($this->superior)->postJson("/api/v1/identidad/autorizaciones/{$uuid}/aprobar")
        ->assertUnprocessable()->assertJsonPath('errors.regla', 'ya_no_corresponde');

    expect($this->sujeto->refresh()->name)->toBe('Nombre Viejo')
        ->and(DB::table('autorizaciones')->value('estado'))->toBe('pendiente')
        ->and(DB::table('autorizaciones')->value('resuelta_por'))->toBeNull()
        ->and(recibieron('autorizacion_resuelta'))->toBe([]);
});

it('rechazar pide el motivo, no aplica nada y se lo cuenta a quien pidió', function (): void {
    $uuid = pedirAutorizacion($this->sujeto, $this->pide)->autorizacionUuid;
    $this->actingAs($this->superior);

    $this->postJson("/api/v1/identidad/autorizaciones/{$uuid}/rechazar")->assertUnprocessable()->assertJsonValidationErrors('motivo');
    $this->postJson("/api/v1/identidad/autorizaciones/{$uuid}/rechazar", ['motivo' => 'El nombre está bien'])
        ->assertOk()->assertJsonPath('data.estado', 'rechazada')->assertJsonPath('data.motivo_resolucion', 'El nombre está bien');

    expect($this->sujeto->refresh()->name)->toBe('Nombre Viejo')
        ->and(CambioDeNombreDePrueba::$rechazadas)->toHaveCount(1)
        ->and(Aviso::query()->where('tipo', 'autorizacion_resuelta')->sole()->cuerpo)->toContain('rechazó')->toContain('El nombre está bien')
        ->and((bool) RegistroActividad::query()->where('accion', 'identidad.autorizacion_rechazada')->sole()->excepcion)->toBeTrue();
});

it('después de un rechazo se puede volver a pedir', function (): void {
    $primero = pedirAutorizacion($this->sujeto, $this->pide)->autorizacionUuid;
    $this->actingAs($this->superior)->postJson("/api/v1/identidad/autorizaciones/{$primero}/rechazar", ['motivo' => 'No'])->assertOk();

    expect(pedirAutorizacion($this->sujeto, $this->pide)->autorizacionUuid)->not->toBe($primero);
});

it('nadie autoriza su propio pedido', function (): void {
    $uuid = pedirAutorizacion($this->sujeto, $this->superior)->autorizacionUuid;

    $this->actingAs($this->superior)->postJson("/api/v1/identidad/autorizaciones/{$uuid}/aprobar")->assertForbidden();
    $this->getJson('/api/v1/identidad/autorizaciones/pendientes')->assertOk()->assertJsonCount(0, 'data');

    expect($this->sujeto->refresh()->name)->toBe('Nombre Viejo');
});

it('quien no puede ver el pedido no lo ve ni lo resuelve: le responde igual que uno que no existe', function (): void {
    $uuid = pedirAutorizacion($this->sujeto, $this->pide)->autorizacionUuid;
    actingAsWithPermissions(['identidad.usuarios']);
    $nadie = '019b0000-0000-7000-8000-000000000000';
    $pedidos = [
        fn (string $u) => $this->getJson("/api/v1/identidad/autorizaciones/{$u}"),
        fn (string $u) => $this->postJson("/api/v1/identidad/autorizaciones/{$u}/aprobar"),
        fn (string $u) => $this->postJson("/api/v1/identidad/autorizaciones/{$u}/rechazar", ['motivo' => 'No']),
        fn (string $u) => $this->postJson("/api/v1/identidad/autorizaciones/{$u}/rechazar"),
    ];

    foreach ($pedidos as $pedir) {
        $ajeno = $pedir($uuid);
        $inexistente = $pedir($nadie);
        $ajeno->assertNotFound();
        expect($ajeno->json())->toBe($inexistente->json())->and($inexistente->status())->toBe(404);
    }

    $this->getJson('/api/v1/identidad/autorizaciones/pendientes')->assertOk()->assertJsonCount(0, 'data');
    expect($this->sujeto->refresh()->name)->toBe('Nombre Viejo')
        ->and(DB::table('autorizaciones')->where('uuid', $uuid)->value('estado'))->toBe('pendiente');
});

it('quien ve el pedido pero no le toca resolverlo recibe 403: quien lo pidió', function (): void {
    $uuid = pedirAutorizacion($this->sujeto, $this->pide)->autorizacionUuid;
    $this->actingAs($this->pide);

    $this->getJson("/api/v1/identidad/autorizaciones/{$uuid}")->assertOk();
    $this->postJson("/api/v1/identidad/autorizaciones/{$uuid}/aprobar")->assertForbidden();
    $this->postJson("/api/v1/identidad/autorizaciones/{$uuid}/rechazar", ['motivo' => 'No'])->assertForbidden();
    expect($this->sujeto->refresh()->name)->toBe('Nombre Viejo');
});

it('cada superior ve lo que espera su respuesta y cada persona lo que pidió', function (): void {
    $uuid = pedirAutorizacion($this->sujeto, $this->pide)->autorizacionUuid;

    $this->actingAs($this->superior)->getJson('/api/v1/identidad/autorizaciones/pendientes')->assertOk()
        ->assertJsonPath('data.0.uuid', $uuid)->assertJsonPath('data.0.accion', 'Cambiar un nombre')
        ->assertJsonPath('data.0.sujeto', ['tipo' => 'persona', 'uuid' => $this->sujeto->uuid])->assertJsonPath('data.0.puede_resolver', true);
    $this->getJson('/api/v1/identidad/autorizaciones/mias')->assertOk()->assertJsonCount(0, 'data');

    $this->actingAs($this->pide)->getJson('/api/v1/identidad/autorizaciones/mias')->assertOk()
        ->assertJsonPath('data.0.estado_etiqueta', 'Esperando autorización')->assertJsonPath('data.0.puede_resolver', false);
    $this->getJson("/api/v1/identidad/autorizaciones/{$uuid}")->assertOk();
});

it('el cliente configura qué acciones piden autorización; la que no la pide se aplica y deja la huella', function (): void {
    $this->actingAs(usuarioConPermisos(['parametros.editar']));
    $this->getJson('/api/v1/identidad/autorizaciones/tipos')->assertOk()
        ->assertJsonFragment(['tipo' => 'prueba_cambio_de_nombre', 'accion' => 'Cambiar un nombre', 'requiere' => true, 'se_puede_desactivar' => true]);
    $this->putJson('/api/v1/identidad/autorizaciones/tipos/prueba_cambio_de_nombre', ['requiere' => false])->assertOk();

    $resultado = pedirAutorizacion($this->sujeto, $this->pide);

    expect($resultado->aplicada)->toBeTrue()
        ->and($resultado->autorizacionUuid)->toBeNull()
        ->and($this->sujeto->refresh()->name)->toBe('Nombre Nuevo')
        ->and(CambioDeNombreDePrueba::$aplicadas[0]->id)->toBeNull()
        ->and(Aviso::query()->where('tipo', 'autorizacion_pedida')->exists())->toBeFalse()
        ->and((bool) RegistroActividad::query()->where('accion', 'identidad.autorizacion_no_requerida')->sole()->excepcion)->toBeTrue()
        ->and(RegistroActividad::query()->where('accion', 'identidad.autorizaciones_configuradas')->sole()->detalle['accion'])->toBe('Cambiar un nombre');
});

it('una acción que siempre pide autorización no se puede desactivar', function (): void {
    $this->actingAs(usuarioConPermisos(['parametros.editar']));

    $this->putJson('/api/v1/identidad/autorizaciones/tipos/prueba_obligatoria', ['requiere' => false])
        ->assertUnprocessable()->assertJsonPath('errors.regla', 'autorizacion_obligatoria');
});

it('sin el casillero de valores configurables no se cambia qué pide autorización', function (): void {
    $this->actingAs($this->superior);

    $this->getJson('/api/v1/identidad/autorizaciones/tipos')->assertForbidden();
    $this->putJson('/api/v1/identidad/autorizaciones/tipos/prueba_cambio_de_nombre', ['requiere' => false])->assertForbidden();
});

it('pedir un tipo que ningún módulo registró es un error de programación', function (): void {
    pedirAutorizacion($this->sujeto, $this->pide, 'no_existe');
})->throws(LogicException::class, 'Ningún módulo registró');

it('el inicio de quien autoriza cuenta los pedidos que esperan su respuesta; a quien no autoriza nada no le aparece', function (): void {
    pedirAutorizacion($this->sujeto, $this->pide);

    $this->actingAs($this->superior)->getJson('/api/v1/identidad/inicio')->assertOk()
        ->assertJsonPath('data.numeros.0.clave', 'autorizaciones_pendientes')->assertJsonPath('data.numeros.0.valor', 1);
    $this->actingAs($this->pide)->getJson('/api/v1/identidad/inicio')->assertOk()->assertJsonPath('data.numeros', []);
});
