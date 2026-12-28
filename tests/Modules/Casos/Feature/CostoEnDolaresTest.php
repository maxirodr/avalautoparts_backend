<?php

declare(strict_types=1);

use App\Modules\Casos\Application\Actions\RegisterCasoAction;
use App\Modules\Casos\Application\Data\FichaCasoData;
use App\Modules\Casos\Domain\Enums\EstadoPago;
use App\Modules\Casos\Domain\Enums\TipoCaso;
use App\Modules\Casos\Domain\Enums\Variante08;
use App\Modules\Casos\Domain\Models\Caso;
use App\Modules\Casos\Domain\Ports\FuenteDeCotizacion;
use App\Modules\Casos\Domain\ValueObjects\ValorDelDolar;
use App\Modules\Casos\Infrastructure\Cotizacion\BancoNacionPorArgentinaDatos;
use Carbon\CarbonImmutable;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;

/** La fuente reemplazada por un doble: los días que conoce y ninguno más. */
final class FuenteDePrueba implements FuenteDeCotizacion
{
    /** @param  array<string, ValorDelDolar>  $dias */
    public function __construct(public array $dias) {}

    public function delDia(CarbonImmutable $dia): ?ValorDelDolar
    {
        return $this->dias[$dia->toDateString()] ?? null;
    }
}

beforeEach(function (): void {
    sembrarBase();
    rpDesdeElRangoDePrueba();
    $this->travelTo('2026-12-21 12:00:00');
    $this->fuente = new FuenteDePrueba([
        '2026-12-17' => new ValorDelDolar('1000', '1100'),
        '2026-12-18' => new ValorDelDolar('1600', '1650'),
    ]);
    app()->instance(FuenteDeCotizacion::class, $this->fuente);
    actingAsRolInicial('Administración');
});

/** @param  array<string, mixed>  $cambios */
function guardarCosto(Caso $caso, array $cambios): Illuminate\Testing\TestResponse
{
    return test()->putJson("/api/v1/casos/{$caso->uuid}/costo", ['estado_pago' => 'se_adeuda', ...$cambios]);
}

it('toma sola la cotización del día del pago, valor medio entre compra y venta', function (): void {
    guardarCosto(casoDePrueba(), ['costo_usd' => 100000, 'fecha_pago' => '2026-12-17'])->assertOk()
        ->assertJsonPath('data.costo', 105000000)
        ->assertJsonPath('data.cotizacion.origen', 'automatica')
        ->assertJsonPath('data.cotizacion.promedio', '1050.0000');
});

it('un domingo toma la del último día hábil anterior y lo marca', function (): void {
    guardarCosto(casoDePrueba(), ['costo_usd' => 100000, 'fecha_pago' => '2026-12-20'])->assertOk()
        ->assertJsonPath('data.costo', 162500000)
        ->assertJsonPath('data.cotizacion.origen', 'dia_habil_anterior')
        ->assertJsonPath('data.cotizacion.fecha', '2026-12-18');
});

it('con la fuente caída queda pendiente, sin inventar el valor, y se completa sola cuando vuelve', function (): void {
    $dias = $this->fuente->dias;
    $this->fuente->dias = [];
    $caso = casoDePrueba();

    guardarCosto($caso, ['costo_usd' => 100000, 'fecha_pago' => '2026-12-18'])->assertOk()
        ->assertJsonPath('data.costo', null)->assertJsonPath('data.cotizacion', null)->assertJsonPath('data.cotizacion_pendiente', true);

    $this->artisan('casos:cotizar-pendientes')->assertSuccessful();
    expect($caso->refresh()->costo)->toBeNull();

    $this->fuente->dias = $dias;
    $this->artisan('casos:cotizar-pendientes')->assertSuccessful();
    expect($caso->refresh()->costo)->toBe(162500000);
});

it('la cotización cargada a mano queda marcada, y corregir otro dato no la cambia', function (): void {
    $caso = casoDePrueba();
    $datos = ['costo_usd' => 100000, 'fecha_pago' => '2026-12-18'];

    guardarCosto($caso, [...$datos, 'cotizacion_manual' => ['compra' => '1500', 'venta' => '1520']])->assertOk()
        ->assertJsonPath('data.costo', 151000000)->assertJsonPath('data.cotizacion.origen', 'manual');
    guardarCosto($caso, [...$datos, 'estado_pago' => 'pagado'])->assertOk()
        ->assertJsonPath('data.costo', 151000000)->assertJsonPath('data.estado_pago.valor', 'pagado');
});

it('no acepta pesos y dólares a la vez ni un pago futuro, y sin permiso no se carga', function (): void {
    $caso = casoDePrueba();
    guardarCosto($caso, ['costo' => 1, 'costo_usd' => 1])->assertUnprocessable()->assertJsonStructure(['errors' => ['costo']]);
    guardarCosto($caso, ['costo_usd' => 1, 'fecha_pago' => '2026-12-25'])->assertUnprocessable();

    actingAsWithPermissions(['casos.ver', 'casos.ver_costos']);
    guardarCosto($caso, ['costo' => 1])->assertForbidden();
});

it('la fuente del Banco Nación: lee el día, y si falla o responde otra cosa no devuelve valor', function (): void {
    $dia = CarbonImmutable::parse('2026-12-18');
    $fuente = new BancoNacionPorArgentinaDatos;
    Http::preventStrayRequests();
    Http::fakeSequence('*/oficial/2026/12/18')
        ->push(['casa' => 'oficial', 'compra' => 1600, 'venta' => 1650, 'fecha' => '2026-12-18'])
        ->push(['compra' => 1600, 'venta' => 1650, 'fecha' => '2026-12-17'])
        ->push(['compra' => 0, 'venta' => 1650, 'fecha' => '2026-12-18'])
        ->push('mantenimiento', 503)
        ->push([], 404);

    expect($fuente->delDia($dia)?->venta)->toBe('1650.0000');
    foreach (range(1, 4) as $_) {
        expect($fuente->delDia($dia))->toBeNull();
    }

    Http::swap(new Illuminate\Http\Client\Factory);
    Http::fake(fn () => throw new ConnectionException('sin red'));
    expect($fuente->delDia($dia))->toBeNull();
});

it('un 08 guarda el costo en dólares con su cotización y la fecha del pago, y puede quedar para pagar', function (): void {
    $ficha = fichaDePrueba(TipoCaso::Formulario08, 'ZZ995ZZ');
    $caso = app(RegisterCasoAction::class)->execute(new FichaCasoData(...[...get_object_vars($ficha), 'variante08' => Variante08::RecuperoRobo]), actorDePrueba());

    guardarCosto($caso, ['costo_usd' => 100000, 'fecha_pago' => '2026-12-18', 'estado_pago' => 'para_pagar'])->assertOk()
        ->assertJsonPath('data.costo', 162500000)
        ->assertJsonPath('data.estado_pago.valor', 'para_pagar')
        ->assertJsonPath('data.cotizacion.origen', 'automatica')
        ->assertJsonPath('data.cotizacion.fecha', '2026-12-18');
    expect($caso->refresh()->estado_pago)->toBe(EstadoPago::ParaPagar);
});
