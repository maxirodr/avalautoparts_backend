<?php

declare(strict_types=1);

use App\Models\User;
use App\Modules\Importacion\Application\Actions\ApplyImportacionAction;
use App\Modules\Importacion\Application\Actions\PrepareImportacionAction;
use App\Modules\Importacion\Application\Actions\ResolverVentaPendienteAction;
use App\Modules\Importacion\Application\Data\ImportarArchivoData;
use App\Modules\Importacion\Domain\Enums\EstadoVentaVieja;
use App\Modules\Importacion\Domain\Enums\MotivoVentaPendiente;
use App\Modules\Importacion\Domain\Enums\TipoImportacion;
use App\Modules\Importacion\Domain\Models\Importacion;
use App\Modules\Importacion\Domain\Models\VentaSistemaViejo;
use App\Shared\Auth\Actor;
use App\Shared\Auth\Origen;
use App\Shared\Exceptions\ReglaDeNegocioException;
use Illuminate\Support\Facades\DB;
use Tests\Modules\Importacion\Support\Planillas;

/*
| E1-IMP-07 con el listado ficticio de plan-de-pruebas.md:411: una venta con oblea `0009900007` (cruza sin ceros), una
| sin oblea por RP + pieza, cuatro cubiertas del mismo RP (cruza con más de una), una que no cruza; al día siguiente
| el mismo listado sin una fila ya descontada.
*/

const VENTAS = ['Pieza', 'Marca', 'Modelo', 'Submodelo', 'Oblea', 'Ubicación', 'RP', 'Tipo Stock'];

beforeEach(function (): void {
    sembrarBase();
    $this->quien = User::factory()->create();
    DB::table('ubicaciones_funciones')->insert(['ubicacion_id' => ubicacion('Ruta')->id, 'funcion' => 'guarda_autopartes']);
    cargarCorrida(TipoImportacion::Casos, [['Alta 04d', 'IPV'], ['92001', 'Sí'], ['92002', 'Sí']]);
    cargarCorrida(TipoImportacion::Stock, [
        ['Pieza', 'Oblea', 'Ubicación', 'RP'],
        ['Alternador', '0009900007', 'Estante Ficticio', '92001'],
        ['Motor de Arranque', '', 'Estante Ficticio', '92001'],
        ['Radiador de Agua', '', 'Estante Ficticio', '92002'],
        ['Radiador de Agua', '', 'Estante Ficticio', '92002'],
    ], ubicacion('Ruta')->id);
});

afterEach(fn () => Planillas::limpiar());

/** @param  list<list<string>>  $filas */
function cargarCorrida(TipoImportacion $tipo, array $filas, ?int $ubicacionId = null): Importacion
{
    $importacion = app(PrepareImportacionAction::class)->execute(
        new ImportarArchivoData($tipo, Planillas::csv($filas), 'listado.csv', null, $ubicacionId),
        test()->quien->id,
    );

    return app(ApplyImportacionAction::class)->execute($importacion->uuid, test()->quien->id);
}

/** @return list<list<string>> */
function listadoDelDia(bool $conLaDeOblea = true): array
{
    return array_values(array_filter([
        VENTAS,
        $conLaDeOblea ? ['Alternador', 'Marca Ficticia', '', '', '9900007', '', '', 'Con RUDAC'] : null,
        ['Motor de Arranque', '', '', '', '', '', '92001', ''],
        ['Radiador de Agua', '', '', '', '', '', '92002', ''],
        ['Pieza Que No Está', '', '', '', '', '', '92009', ''],
    ]));
}

function estadoComercial(string $pieza, int $rp): array
{
    return DB::table('piezas')->join('piezas_catalogo', 'piezas_catalogo.id', '=', 'piezas.pieza_catalogo_id')
        ->where('piezas.rp', $rp)->where('piezas_catalogo.descripcion', $pieza)->orderBy('piezas.id')->pluck('estado_comercial')->all();
}

function enElMostrador(int $rp): int
{
    return DB::table('mostrador_piezas')->where('rp', $rp)->count();
}

it('descuenta solo lo que cruza con una sola pieza: por oblea sin ceros o por RP + pieza', function (): void {
    expect(enElMostrador(92001))->toBe(2);

    cargarCorrida(TipoImportacion::VentasSistemaViejo, listadoDelDia());

    expect(enElMostrador(92001))->toBe(0)
        ->and(enElMostrador(92002))->toBe(2)
        ->and(estadoComercial('ALTERNADOR', 92001))->toBe(['vendida'])
        ->and(estadoComercial('MOTOR DE ARRANQUE', 92001))->toBe(['vendida'])
        ->and(estadoComercial('RADIADOR DE AGUA', 92002))->toBe(['disponible', 'disponible'])
        ->and(VentaSistemaViejo::query()->where('estado', 'pendiente')->pluck('motivo')->map(fn ($m) => $m->value)->sort()->values()->all())
        ->toBe([MotivoVentaPendiente::MasDeUna->value, MotivoVentaPendiente::NoCruza->value]);
});

it('subir el mismo listado dos veces, o el del día siguiente igual, no descuenta dos veces', function (): void {
    $primera = cargarCorrida(TipoImportacion::VentasSistemaViejo, listadoDelDia());
    $otraVez = cargarCorrida(TipoImportacion::VentasSistemaViejo, listadoDelDia());
    cargarCorrida(TipoImportacion::VentasSistemaViejo, [...listadoDelDia(), ['Otra Pieza Que No Está', '', '', '', '', '', '', '']]);

    expect($otraVez->id)->toBe($primera->id)
        ->and(estadoComercial('ALTERNADOR', 92001))->toBe(['vendida'])
        ->and(VentaSistemaViejo::query()->where('estado', EstadoVentaVieja::Descontada->value)->count())->toBe(2);
});

it('cuatro cubiertas del mismo RP son cuatro ventas distintas, no duplicadas', function (): void {
    $cuatro = [VENTAS, ...array_fill(0, 4, ['Radiador de Agua', '', '', '', '', '', '92002', ''])];

    $corrida = cargarCorrida(TipoImportacion::VentasSistemaViejo, $cuatro);

    expect($corrida->filas_error)->toBe(0)
        ->and(VentaSistemaViejo::query()->where('clave', 'rp:92002|radiador de agua')->orderBy('orden')->pluck('orden')->all())->toBe([1, 2, 3, 4])
        ->and(estadoComercial('RADIADOR DE AGUA', 92002))->toBe(['disponible', 'disponible']);
});

it('la venta que desaparece del listado («Recuperar Venta») devuelve la pieza', function (): void {
    cargarCorrida(TipoImportacion::VentasSistemaViejo, listadoDelDia());
    cargarCorrida(TipoImportacion::VentasSistemaViejo, listadoDelDia(conLaDeOblea: false));

    expect(estadoComercial('ALTERNADOR', 92001))->toBe(['disponible'])
        ->and(enElMostrador(92001))->toBe(1)
        ->and(estadoComercial('MOTOR DE ARRANQUE', 92001))->toBe(['vendida'])
        ->and(VentaSistemaViejo::query()->where('clave', 'oblea:9900007')->value('estado'))->toBe(EstadoVentaVieja::Recuperada);
});

it('lo que cruza con más de una se resuelve a mano eligiendo la pieza, y no se resuelve dos veces', function (): void {
    cargarCorrida(TipoImportacion::VentasSistemaViejo, listadoDelDia());
    $venta = VentaSistemaViejo::query()->where('motivo', MotivoVentaPendiente::MasDeUna->value)->sole();
    $pieza = DB::table('piezas')->where('rp', 92002)->orderBy('id')->value('uuid');
    $actor = new Actor($this->quien, Origen::sistema());

    app(ResolverVentaPendienteAction::class)->execute($venta->uuid, $pieza, $actor);

    expect($venta->refresh()->estado)->toBe(EstadoVentaVieja::Resuelta)
        ->and(estadoComercial('RADIADOR DE AGUA', 92002))->toBe(['vendida', 'disponible'])
        ->and(fn () => app(ResolverVentaPendienteAction::class)->execute($venta->uuid, null, $actor))
        ->toThrow(ReglaDeNegocioException::class);
});

it('lo que no cruza se descarta a mano sin tocar el stock', function (): void {
    cargarCorrida(TipoImportacion::VentasSistemaViejo, listadoDelDia());
    $venta = VentaSistemaViejo::query()->where('motivo', MotivoVentaPendiente::NoCruza->value)->sole();

    app(ResolverVentaPendienteAction::class)->execute($venta->uuid, null, new Actor($this->quien, Origen::sistema()));

    expect($venta->refresh()->estado)->toBe(EstadoVentaVieja::Descartada)
        ->and(estadoComercial('RADIADOR DE AGUA', 92002))->toBe(['disponible', 'disponible']);
});
