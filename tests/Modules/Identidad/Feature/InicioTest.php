<?php

declare(strict_types=1);

use App\Models\User;
use App\Modules\Casos\Contracts\CasosPermiso;
use App\Modules\Predio\Contracts\PredioPermiso;
use App\Modules\Stock\Contracts\StockPermiso;
use App\Shared\Auth\Actor;
use App\Shared\Inicio\AccesoDeInicio;
use App\Shared\Inicio\CatalogoDeInicio;
use App\Shared\Inicio\NumeroDeInicio;
use App\Shared\Inicio\NumerosDeInicio;
use Illuminate\Support\Facades\DB;

beforeEach(fn () => sembrarBase());

/**
 * Las pantallas de la primera entrega con el orden acordado (README de Identidad): las declara cada módulo cuando
 * existen. Acá se arma un catálogo propio para probar la regla sin depender de qué módulo ya llegó.
 */
function catalogoDeLaPrimeraEntrega(): void
{
    $catalogo = new CatalogoDeInicio;
    $catalogo->registrarEnum(App\Modules\Identidad\Contracts\IdentidadInicio::class);
    $catalogo->registrar(new AccesoDeInicio('recepcion', 'Recepción', [PredioPermiso::Recibir], orden: 100, abre: 100));
    $catalogo->registrar(new AccesoDeInicio('ocupacion', 'Ocupación del predio', [PredioPermiso::Planificar], orden: 200, abre: 200));
    $catalogo->registrar(new AccesoDeInicio('casos', 'Casos', [CasosPermiso::Ver], orden: 300, abre: 300));
    $catalogo->registrar(new AccesoDeInicio('logistica', 'Logística de vehículos', [CasosPermiso::Logistica], orden: 400, abre: 400));
    $catalogo->registrar(new AccesoDeInicio('consulta_stock', 'Consulta de stock', [StockPermiso::Consultar], orden: 500, abre: 500));
    $catalogo->registrar(new AccesoDeInicio('piezas_sugeridas', 'Piezas sugeridas', [StockPermiso::ConfirmarPieza], orden: 510));
    app()->instance(CatalogoDeInicio::class, $catalogo);
}

it('cada rol de arranque abre donde fija el documento', function (string $rol, ?string $abre): void {
    catalogoDeLaPrimeraEntrega();
    actingAsRolInicial($rol);

    $this->getJson('/api/v1/identidad/inicio')->assertOk()->assertJsonPath('data.abre.clave', $abre);
})->with([
    ['Predio', 'recepcion'],
    ['Supervisión y dirección', 'ocupacion'],
    ['Administración', 'casos'],
    ['Depósito y logística', 'logistica'],
    ['Buscador', 'consulta_stock'],
    ['Vendedor', 'consulta_stock'],
    ['Administrador', 'usuarios'],
    ['Facturación', null],
]);

it('el receptor, el vendedor y quien planifica ya abren en su pantalla', function (string $rol, string $abre): void {
    actingAsRolInicial($rol);

    $this->getJson('/api/v1/identidad/inicio')->assertOk()->assertJsonPath('data.abre.clave', $abre);
})->with([['Predio', 'recepcion'], ['Supervisión y dirección', 'ocupacion'], ['Vendedor', 'consulta_stock'], ['Buscador', 'consulta_stock']]);

it('los accesos salen de los permisos de la persona, no de su rol', function (): void {
    catalogoDeLaPrimeraEntrega();
    actingAsWithPermissions(['stock.confirmar_pieza', 'identidad.roles']);

    $this->getJson('/api/v1/identidad/inicio')->assertOk()
        ->assertJsonPath('data.abre', null)
        ->assertJsonPath('data.accesos', [
            ['clave' => 'piezas_sugeridas', 'nombre' => 'Piezas sugeridas'],
            ['clave' => 'permisos', 'nombre' => 'Permisos'],
        ]);
});

it('con varios roles muestra a lo sumo cuatro accesos y abre en el primero del orden acordado', function (): void {
    catalogoDeLaPrimeraEntrega();
    actingAsWithPermissions(['predio.recibir', 'casos.ver', 'stock.consultar', 'stock.confirmar_pieza', 'identidad.usuarios']);

    $this->getJson('/api/v1/identidad/inicio')->assertOk()->assertJsonPath('data.abre.clave', 'recepcion')->assertJsonCount(4, 'data.accesos');
});

it('un acceso quitado a la persona desaparece de su inicio', function (): void {
    catalogoDeLaPrimeraEntrega();
    $persona = usuarioConRolInicial('Predio');
    DB::table('user_permiso_ajuste')->insert([
        'user_id' => $persona->id, 'permiso_id' => DB::table('permisos')->where('clave', 'predio.recibir')->value('id'),
        'efecto' => 'quita', 'motivo' => 'Prueba', 'otorgado_por' => $persona->id, 'created_at' => now(),
    ]);

    $this->actingAs($persona)->getJson('/api/v1/identidad/inicio')->assertOk()->assertJsonPath('data.abre', null);
});

it('no muestra accesos de módulos que todavía no declararon su pantalla', function (): void {
    actingAsRolInicial('Facturación');

    $this->getJson('/api/v1/identidad/inicio')->assertOk()
        ->assertJsonPath('data', ['abre' => null, 'accesos' => [], 'numeros' => []]);
});

it('el administrador de un área entra a Usuarios desde su inicio', function (): void {
    $persona = User::factory()->create();
    DB::table('user_area_admin')->insert(['user_id' => $persona->id, 'area_id' => DB::table('areas')->value('id'), 'created_at' => now()]);

    $this->actingAs($persona)->getJson('/api/v1/identidad/inicio')->assertOk()
        ->assertJsonPath('data.abre.clave', 'usuarios')->assertJsonPath('data.accesos.0.clave', 'usuarios');
});

it('los números los pone cada módulo con el dato, para la persona que mira', function (): void {
    app()->bind('numeros_de_prueba', fn (): NumerosDeInicio => new class implements NumerosDeInicio
    {
        public function para(Actor $actor): array
        {
            return [new NumeroDeInicio('de_prueba', 'Número de prueba', $actor->userId(), 'recepcion')];
        }
    });
    app()->tag(['numeros_de_prueba'], NumerosDeInicio::TAG);
    $persona = actingAsWithPermissions(['predio.recibir']);

    $this->getJson('/api/v1/identidad/inicio')->assertOk()
        ->assertJsonPath('data.numeros', [['clave' => 'de_prueba', 'nombre' => 'Número de prueba', 'valor' => $persona->id, 'acceso' => 'recepcion']]);
});

it('sin sesión no hay inicio', function (): void {
    $this->getJson('/api/v1/identidad/inicio')->assertUnauthorized();
});

it('si sobran accesos, entra uno de cada módulo antes que el segundo de uno que ya tiene', function (): void {
    $catalogo = new CatalogoDeInicio;
    $catalogo->registrar(new AccesoDeInicio('a1', 'A uno', [CasosPermiso::Ver], orden: 100), 'A');
    $catalogo->registrar(new AccesoDeInicio('a2', 'A dos', [CasosPermiso::Ver], orden: 110), 'A');
    $catalogo->registrar(new AccesoDeInicio('a3', 'A tres', [CasosPermiso::Ver], orden: 120), 'A');
    $catalogo->registrar(new AccesoDeInicio('b1', 'B uno', [CasosPermiso::Ver], orden: 200), 'B');
    $catalogo->registrar(new AccesoDeInicio('c1', 'C uno', [CasosPermiso::Ver], orden: 300), 'C');
    app()->instance(CatalogoDeInicio::class, $catalogo);
    actingAsWithPermissions(['casos.ver']);

    expect(collect($this->getJson('/api/v1/identidad/inicio')->assertOk()->json('data.accesos'))->pluck('clave')->all())
        ->toBe(['a1', 'a2', 'b1', 'c1']);
});

it('quien mira todas las áreas ve una entrada por área (DH-30)', function (): void {
    actingAsWithPermissions(['casos.ver', 'tramites.consultar', 'stock.consultar', 'identidad.ver_actividad']);

    expect(collect($this->getJson('/api/v1/identidad/inicio')->assertOk()->json('data.accesos'))->pluck('nombre')->all())
        ->toBe(['Casos', 'Bajas en trámite', 'Consulta de stock', 'Registro de actividad']);
});

it('supervisión, con la consulta de stock que le suma la matriz de predio y stock, ve una entrada por área (DH-30)', function (): void {
    $persona = usuarioConRolInicial('Supervisión y dirección');
    DB::table('user_permiso_ajuste')->insert([
        'user_id' => $persona->id, 'permiso_id' => DB::table('permisos')->where('clave', 'stock.consultar')->value('id'),
        'efecto' => 'concede', 'motivo' => 'Prueba', 'otorgado_por' => $persona->id, 'created_at' => now(),
    ]);
    $this->actingAs($persona);

    expect(collect($this->getJson('/api/v1/identidad/inicio')->assertOk()->json('data.accesos'))->pluck('nombre')->all())
        ->toBe(['Ocupación del predio', 'Bajas en trámite', 'Consulta de stock', 'Registro de actividad']);
});
