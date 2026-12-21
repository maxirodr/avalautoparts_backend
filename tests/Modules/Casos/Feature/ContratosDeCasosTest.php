<?php

declare(strict_types=1);

use App\Modules\Casos\Contracts\CasoBloqueos;
use App\Modules\Casos\Contracts\CasoLookup;
use App\Modules\Casos\Contracts\CasoResumen;
use App\Modules\Casos\Contracts\CompaniaMigrada;
use App\Modules\Casos\Contracts\DirectorioTramitadores;
use App\Modules\Casos\Contracts\RegistrarCasoPorIdentificar;
use App\Modules\Casos\Contracts\RegistroCompanias;
use App\Modules\Casos\Contracts\RegistroMarcasModelos;
use App\Modules\Casos\Contracts\RegistroTransportes;
use App\Modules\Casos\Contracts\TramitadorMigrado;
use App\Modules\Casos\Contracts\TransporteMigrado;
use App\Modules\Casos\Domain\Enums\TipoCaso;
use App\Modules\Casos\Domain\Models\Caso;
use App\Modules\Casos\Domain\Models\Compania;
use App\Modules\Casos\Domain\Models\Vehiculo;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

beforeEach(function (): void {
    sembrarBase();
    rpDesdeElRangoDePrueba();
});

it('el receptor encuentra el caso por dominio (como lo escriba), chasis, RP, id y uuid', function (): void {
    $caso = casoDePrueba();
    Vehiculo::query()->where('caso_id', $caso->id)->update(['numero_chasis' => 'CHASIS-E2E-1']);
    $buscar = app(CasoLookup::class);

    $encontrados = [
        $buscar->porDominio('zz 999-zz')[0], $buscar->porChasis(' CHASIS-E2E-1 ')[0],
        $buscar->porRp(RP_DE_PRUEBA), $buscar->porId($caso->id), $buscar->porUuid($caso->uuid),
    ];

    foreach ($encontrados as $resumen) {
        expect($resumen)->toBeInstanceOf(CasoResumen::class)
            ->and($resumen->id)->toBe($caso->id)
            ->and($resumen->rp)->toBe(RP_DE_PRUEBA)
            ->and($resumen->dominio)->toBe('ZZ999ZZ')
            ->and($resumen->tipoCaso)->toBe('baja_04d');
    }

    expect($buscar->porRp(1))->toBeNull()
        ->and($buscar->porDominio(''))->toBe([])
        ->and($buscar->porChasis(' '))->toBe([]);
});

it('con el mismo dominio en un caso anulado y otro en curso, primero sale el que está en curso', function (): void {
    $enCurso = casoDePrueba();
    $anulado = casoDePrueba();
    DB::table('casos')->where('id', $anulado->id)->update(['estado' => 'anulado', 'anulado_at' => now(), 'anulado_motivo' => 'Repetido']);

    expect(array_map(fn (CasoResumen $c) => $c->id, app(CasoLookup::class)->porDominio('ZZ999ZZ')))->toBe([$enCurso->id, $anulado->id]);
});

it('registrar el mismo vehículo por identificar dos veces devuelve el mismo caso', function (): void {
    $uuid = (string) Str::uuid();
    $registro = app(RegistrarCasoPorIdentificar::class);

    $primero = $registro->registrar($uuid, null, 'Sin patente a la vista', null);
    $segundo = $registro->registrar($uuid, null, 'Sin patente a la vista', null);

    expect($segundo)->toBe($primero)
        ->and(Caso::query()->count())->toBe(1)
        ->and(Vehiculo::query()->count())->toBe(1)
        ->and(app(CasoLookup::class)->porUuid($uuid)?->rp)->toBeNull();
});

it('el 08 no se desarma mientras no vuelva al circuito de baja; los demás sí', function (): void {
    $caso08 = casoDePrueba(TipoCaso::Formulario08);
    $baja = casoDePrueba();
    $bloqueos = app(CasoBloqueos::class);

    expect($bloqueos->seDesarma($caso08->id))->toBeFalse()
        ->and($bloqueos->seDesarma($baja->id))->toBeTrue()
        ->and($bloqueos->estaComplicado($baja->id))->toBeFalse()
        ->and($bloqueos->estaAnulado($baja->id))->toBeFalse()
        ->and(fn () => $bloqueos->estaAnulado(999999))->toThrow(ModelNotFoundException::class);

    DB::table('casos')->where('id', $caso08->id)->update(['vuelto_a_baja_at' => now(), 'complicado' => true]);

    expect($bloqueos->seDesarma($caso08->id))->toBeTrue()
        ->and($bloqueos->estaComplicado($caso08->id))->toBeTrue();
});

it('la migración carga compañías y tramitadores sin duplicar ni pisar lo editado en el sistema', function (): void {
    $registro = app(RegistroCompanias::class);
    $migrada = new CompaniaMigrada(razonSocial: 'Aseguradora Ficticia SA', cuit: '20000000028', emails: ['a@e2e.test'], telefono: null, direccion: null);

    $id = $registro->registrarCompania($migrada);
    Compania::query()->whereKey($id)->update(['razon_social' => 'Nombre corregido SA']);

    expect($registro->registrarCompania($migrada))->toBe($id)
        ->and(Compania::query()->findOrFail($id)->razon_social)->toBe('Nombre corregido SA')
        ->and($registro->buscarCompaniaPorCuit('20000000028'))->toBe($id)
        ->and($registro->buscarCompaniaPorRazonSocial('NOMBRE CORREGIDO SA'))->toBe($id)
        ->and($registro->buscarCompaniaPorRazonSocial('Otra'))->toBeNull();

    $tramitador = new TramitadorMigrado(nombre: 'Tramitador Ficticio', email: 't@e2e.test', telefono: null);
    expect($registro->registrarTramitador($id, $tramitador))->toBe($registro->registrarTramitador($id, $tramitador));

    $directorio = app(DirectorioTramitadores::class)->tramitadoresDe($id);
    expect($directorio)->toHaveCount(1)
        ->and($directorio[0]->email)->toBe('t@e2e.test')
        ->and($directorio[0]->activo)->toBeTrue();
});

it('dos compañías con la misma razón social no se adivinan', function (): void {
    companiaDePrueba('Repetida SA');
    companiaDePrueba('Repetida SA');

    expect(app(RegistroCompanias::class)->buscarCompaniaPorRazonSocial('Repetida SA'))->toBeNull();
});

it('marcas, modelos y transportes se cargan una sola vez', function (): void {
    $maestros = app(RegistroMarcasModelos::class);
    $marca = $maestros->registrarMarca('Marca Ficticia');
    $transporte = new TransporteMigrado(razonSocial: 'Grúas Ficticias', cuit: '20000000036', propio: null, emails: [], telefono: null, direccion: null);

    expect($maestros->registrarMarca('Marca Ficticia'))->toBe($marca)
        ->and($maestros->registrarModelo($marca, 'Modelo X'))->toBe($maestros->registrarModelo($marca, 'Modelo X'))
        ->and(app(RegistroTransportes::class)->registrarTransporte($transporte))->toBe(app(RegistroTransportes::class)->registrarTransporte($transporte));
});
