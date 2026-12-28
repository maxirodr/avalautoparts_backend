<?php

declare(strict_types=1);

use App\Modules\Avisos\Contracts\RegistroMensajesPreseteados;
use App\Modules\Casos\Contracts\CasosParametro;
use App\Modules\Casos\Domain\Enums\EstadoPago;
use App\Modules\Casos\Domain\Enums\TipoCaso;
use App\Modules\Casos\Domain\Models\Caso;
use App\Modules\Casos\Domain\Models\Compania;
use App\Modules\Casos\Domain\Models\FacturaProveedor;
use App\Modules\Casos\Domain\Models\OrdenPago;
use App\Shared\Parametros\Parametro;
use App\Shared\Parametros\Parametros;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

beforeEach(function (): void {
    sembrarBase();
    rpDesdeElRangoDePrueba();
    $this->travelTo('2026-12-21 12:00:00');
    $this->compania = companiaDePrueba();
    actingAsRolInicial('Administración');
});

/**
 * @param  list<Caso>  $casos
 * @param  array<string, mixed>  $cambios
 * @return array<string, mixed>
 */
function facturaDePrueba(Compania $compania, array $casos, array $cambios = []): array
{
    return ['compania' => $compania->uuid, 'tipo_comprobante' => 'FA', 'numero' => '0001-00000001', 'fecha' => '2026-12-10', 'importe_total' => 300000,
        'casos' => array_map(static fn (Caso $c): array => ['caso' => $c->uuid], $casos), ...$cambios];
}

/** @param  list<string>  $facturas */
function pagar(array $facturas, ?string $uuid = null, array $cambios = []): Illuminate\Testing\TestResponse
{
    return test()->postJson('/api/v1/casos/ordenes-pago', [
        'uuid' => $uuid ?? (string) Str::uuid(), 'fecha' => '2026-12-18', 'medio' => 'Transferencia',
        'facturas' => array_map(static fn (string $f): array => ['factura' => $f], $facturas), ...$cambios,
    ]);
}

/** @return list<int|null> los RP que lista la bandeja con ese filtro */
function rpDeLaBandeja(string $filtro): array
{
    return test()->getJson("/api/v1/casos?{$filtro}")->assertOk()->json('data.*.rp');
}

it('una factura cubre varios vehículos, con su imagen, y deja de faltarles', function (): void {
    $a = casoDePrueba(compania: $this->compania);
    $b = casoDePrueba(dominio: 'ZZ888ZZ', compania: $this->compania);
    $sin = casoDePrueba(dominio: 'ZZ777ZZ', compania: $this->compania);

    $url = $this->post('/api/v1/casos/facturas', [...facturaDePrueba($this->compania, [$a, $b]), 'imagen' => archivoSubido('f.pdf', "%PDF-1.4\n%%EOF")], ['Accept' => 'application/json'])
        ->assertCreated()->assertJsonPath('data.saldo', 300000)->assertJsonPath('data.vehiculos.*.rp', [$a->rp, $b->rp])->json('data.url');

    expect(rpDeLaBandeja('sin_factura=1'))->toBe([$sin->rp])
        ->and(rpDeLaBandeja('sin_factura=1&estado_pago[]=pagado'))->toBe([]);
    $this->get($url)->assertOk();
    actingAsWithPermissions(['casos.ver']);
    $this->getJson($url)->assertForbidden();
});

it('la de "vehículos varios" se carga sin ellos y se completa después; la repetida no entra', function (): void {
    $caso = casoDePrueba(compania: $this->compania);

    $this->postJson('/api/v1/casos/facturas', facturaDePrueba($this->compania, []))->assertUnprocessable()->assertJsonPath('errors.regla', 'factura_sin_vehiculos');
    $uuid = $this->postJson('/api/v1/casos/facturas', facturaDePrueba($this->compania, [], ['sin_detalle' => true]))->assertCreated()->json('data.uuid');
    $this->postJson('/api/v1/casos/facturas', facturaDePrueba($this->compania, [$caso]))->assertUnprocessable()->assertJsonPath('errors.regla', 'factura_repetida');

    // Pagada antes de identificar los vehículos: al identificarlos quedan pagados.
    pagar([$uuid])->assertCreated();
    $this->putJson("/api/v1/casos/facturas/{$uuid}", facturaDePrueba($this->compania, [$caso], ['sin_detalle' => true]))->assertOk()->assertJsonPath('data.pagada', true);
    expect($caso->refresh()->estado_pago)->toBe(EstadoPago::Pagado);

    $this->putJson("/api/v1/casos/facturas/{$uuid}", facturaDePrueba($this->compania, [], ['sin_detalle' => true]))
        ->assertUnprocessable()->assertJsonPath('errors.regla', 'factura_con_pagos');
});

it('el 04C sin costo no exige factura y el que tiene costo sí', function (): void {
    casoDePrueba(TipoCaso::Baja04c, compania: companiaDePrueba('Sin costo SA', ['costo_04c' => 'sin_costo']));
    $conCosto = casoDePrueba(TipoCaso::Baja04c, 'ZZ888ZZ', companiaDePrueba('Con costo SA', ['costo_04c' => 'con_costo']));

    expect(rpDeLaBandeja('sin_factura=1'))->toBe([$conCosto->rp]);
});

it('una orden de pago cubre varias facturas, se imputa sola, manda un solo aviso y deja pagados los vehículos', function (): void {
    app(RegistroMensajesPreseteados::class)->registrarMensajePreseteado('Orden de pago', 'Pagamos {importe} por {facturas}: {vehiculos}.');
    app(RegistroMensajesPreseteados::class)->registrarMensajePreseteado('Unidad pagada', 'Pagamos el RP {rp}.');
    $tramitador = tramitadorDePrueba($this->compania);
    $this->putJson("/api/v1/avisos/companias/{$this->compania->id}/tramitadores", ['tramitadores' => [['id' => $tramitador->id, 'avisos' => ['orden_de_pago', 'unidad_pagada']]]])->assertOk();
    $a = casoDePrueba(compania: $this->compania);
    $b = casoDePrueba(dominio: 'ZZ888ZZ', compania: $this->compania);
    $f1 = $this->postJson('/api/v1/casos/facturas', facturaDePrueba($this->compania, [$a]))->json('data.uuid');
    $f2 = $this->postJson('/api/v1/casos/facturas', facturaDePrueba($this->compania, [$a, $b], ['numero' => '0001-00000002', 'importe_total' => 50001]))->json('data.uuid');

    pagar([$f2])->assertCreated()->assertJsonPath('data.importe_total', 50001);
    // A todavía debe la otra factura.
    expect($a->refresh()->estado_pago)->toBe(EstadoPago::SeAdeuda)->and($b->refresh()->estado_pago)->toBe(EstadoPago::Pagado);

    pagar([$f1])->assertCreated();
    expect($a->refresh()->estado_pago)->toBe(EstadoPago::Pagado)
        ->and($a->ultimo_hito)->toBe('pago')
        ->and(DB::table('avisos')->pluck('tipo')->all())->toBe(['orden_de_pago', 'orden_de_pago'])
        ->and(DB::table('avisos')->orderBy('id')->value('cuerpo'))->toBe("Pagamos $ 500,01 por 0001-00000002: RP {$a->rp} ZZ999ZZ, RP {$b->rp} ZZ888ZZ.");
});

it('una sola orden con dos facturas sale con un solo comprobante y un solo aviso', function (): void {
    app(RegistroMensajesPreseteados::class)->registrarMensajePreseteado('Orden de pago', 'Pagamos {importe} por {facturas}: {vehiculos}.');
    $tramitador = tramitadorDePrueba($this->compania);
    $this->putJson("/api/v1/avisos/companias/{$this->compania->id}/tramitadores", ['tramitadores' => [['id' => $tramitador->id, 'avisos' => ['orden_de_pago']]]])->assertOk();
    $a = casoDePrueba(compania: $this->compania);
    $b = casoDePrueba(dominio: 'ZZ888ZZ', compania: $this->compania);
    $f1 = $this->postJson('/api/v1/casos/facturas', facturaDePrueba($this->compania, [$a]))->json('data.uuid');
    $f2 = $this->postJson('/api/v1/casos/facturas', facturaDePrueba($this->compania, [$b], ['numero' => '0001-00000002', 'importe_total' => 50001]))->json('data.uuid');

    pagar([$f1, $f2])->assertCreated()->assertJsonPath('data.importe_total', 350001)->assertJsonCount(2, 'data.facturas');

    expect(OrdenPago::query()->count())->toBe(1)
        ->and($a->refresh()->estado_pago)->toBe(EstadoPago::Pagado)->and($b->refresh()->estado_pago)->toBe(EstadoPago::Pagado)
        ->and(DB::table('avisos')->pluck('tipo')->all())->toBe(['orden_de_pago']);
});

it('confirmar dos veces la misma orden no imputa dos veces, y no se paga de más', function (): void {
    $caso = casoDePrueba(compania: $this->compania);
    $factura = $this->postJson('/api/v1/casos/facturas', facturaDePrueba($this->compania, [$caso]))->json('data.uuid');
    $uuid = (string) Str::uuid();
    $parcial = ['facturas' => [['factura' => $factura, 'importe' => 100000]]];

    pagar([], $uuid, $parcial)->assertCreated()->assertJsonPath('data.numero', 1);
    pagar([], $uuid, $parcial)->assertCreated()->assertJsonPath('data.numero', 1);

    expect(OrdenPago::query()->count())->toBe(1)
        ->and(FacturaProveedor::query()->firstOrFail()->saldo())->toBe(200000)
        ->and($caso->refresh()->estado_pago)->toBe(EstadoPago::SeAdeuda);
    pagar([], null, ['facturas' => [['factura' => $factura, 'importe' => 200001]]])->assertUnprocessable()->assertJsonPath('errors.regla', 'importe_invalido');
    pagar([$factura])->assertCreated();
    pagar([$factura])->assertUnprocessable();
});

it('no mezcla proveedores en una orden', function (): void {
    $otra = companiaDePrueba('Otra SA');
    $f1 = $this->postJson('/api/v1/casos/facturas', facturaDePrueba($this->compania, [casoDePrueba(compania: $this->compania)]))->json('data.uuid');
    $f2 = $this->postJson('/api/v1/casos/facturas', facturaDePrueba($otra, [casoDePrueba(dominio: 'ZZ888ZZ', compania: $otra)]))->json('data.uuid');

    pagar([$f1, $f2])->assertUnprocessable()->assertJsonPath('errors.regla', 'proveedores_distintos');
});

it('los gastos del vehículo suman con lo que costaron sus traslados', function (): void {
    $caso = casoDePrueba();
    [$origen, , $destino] = App\Modules\Predio\Domain\Models\Ubicacion::query()->orderBy('id')->limit(3)->pluck('uuid')->all();
    $this->postJson("/api/v1/casos/{$caso->uuid}/traslados", ['origen' => $origen, 'destino' => $destino, 'grua_propia' => true, 'costo' => 5000])->assertCreated();

    $gasto = $this->postJson("/api/v1/casos/{$caso->uuid}/gastos", ['tipo' => 'tramite', 'concepto' => 'Informe', 'importe' => 1500, 'fecha' => '2026-12-18'])
        ->assertOk()->assertJsonPath('data.gastos_total', 6500)->json('data.gastos.0.uuid');
    $this->deleteJson("/api/v1/casos/{$caso->uuid}/gastos/{$gasto}")->assertOk()->assertJsonPath('data.gastos_total', 5000);
    expect(DB::table('registro_actividad')->where('accion', 'casos.gasto_quitado')->count())->toBe(1);
});

it('exporta el listado filtrado a Excel solo para quien ve los costos', function (): void {
    casoDePrueba(compania: $this->compania);
    $respuesta = $this->get('/api/v1/casos/exportar?sin_factura=1')->assertOk();
    expect($respuesta->streamedContent())->toStartWith('PK');

    actingAsWithPermissions(['casos.ver']);
    $this->getJson('/api/v1/casos/exportar')->assertForbidden();
});

it('sin permiso de pagos no se carga nada, y quien no ve costos no ve la plata', function (): void {
    $caso = casoDePrueba(compania: $this->compania);
    $datos = facturaDePrueba($this->compania, [$caso]);
    actingAsRolInicial('Supervisión y dirección');
    $this->postJson('/api/v1/casos/facturas', $datos)->assertForbidden();

    actingAsWithPermissions(['casos.ver']);
    $this->getJson('/api/v1/casos/facturas')->assertForbidden();
    expect($this->getJson("/api/v1/casos/{$caso->uuid}")->assertOk()->json('data'))->not->toHaveKeys(['costo', 'facturas', 'gastos', 'cotizacion']);
});

it('reclama las facturas que faltan en un correo por compañía, cada tantos días, y queda registrado', function (): void {
    app(RegistroMensajesPreseteados::class)->registrarMensajePreseteado('Factura faltante', 'Faltan {cantidad}: {vehiculos}.');
    $tramitador = tramitadorDePrueba($this->compania);
    $this->putJson("/api/v1/avisos/companias/{$this->compania->id}/tramitadores", ['tramitadores' => [['id' => $tramitador->id, 'avisos' => ['factura_faltante']]]])->assertOk();
    casoDePrueba(compania: $this->compania);
    casoDePrueba(dominio: 'ZZ888ZZ', compania: $this->compania);
    DB::table('casos')->update(['fecha_alta' => '2026-11-01']);

    // Hasta que se define cada cuánto, no reclama.
    $this->artisan('casos:reclamar-facturas')->assertSuccessful();
    expect(DB::table('avisos')->count())->toBe(0);

    Parametro::query()->where('clave', CasosParametro::ReclamoFacturaDias->value)->firstOrFail()->update(['valor' => 7]);
    app(Parametros::class)->olvidar();
    $this->artisan('casos:reclamar-facturas')->assertSuccessful();
    $this->artisan('casos:reclamar-facturas')->assertSuccessful();
    expect(DB::table('avisos')->pluck('cuerpo')->all())->toHaveCount(1)
        ->and(DB::table('avisos')->value('cuerpo'))->toStartWith('Faltan 2: RP ');

    $this->travel(7)->days();
    $this->artisan('casos:reclamar-facturas')->assertSuccessful();
    expect(DB::table('avisos')->count())->toBe(2);
});

it('las personas que el cliente eligió para el reclamo se enteran de cada uno que sale, y si no eligió a nadie no le llega a nadie', function (): void {
    app(RegistroMensajesPreseteados::class)->registrarMensajePreseteado('Factura faltante', 'Faltan {cantidad}: {vehiculos}.');
    $tramitador = tramitadorDePrueba($this->compania);
    $this->putJson("/api/v1/avisos/companias/{$this->compania->id}/tramitadores", ['tramitadores' => [['id' => $tramitador->id, 'avisos' => ['factura_faltante']]]])->assertOk();
    casoDePrueba(compania: $this->compania);
    DB::table('casos')->update(['fecha_alta' => '2026-11-01']);
    Parametro::query()->where('clave', CasosParametro::ReclamoFacturaDias->value)->firstOrFail()->update(['valor' => 7]);
    app(Parametros::class)->olvidar();

    $this->artisan('casos:reclamar-facturas')->assertSuccessful();
    expect(DB::table('avisos')->where('sujeto_tipo', 'compania')->count())->toBe(1);

    $elegida = usuarioConRolInicial('Administración');
    $this->putJson('/api/v1/avisos/suscripciones/factura_faltante', ['personas' => [$elegida->uuid], 'roles' => [], 'permisos' => []])->assertOk();
    $this->travel(7)->days();
    $this->artisan('casos:reclamar-facturas')->assertSuccessful();

    $interno = DB::table('avisos')->where('idempotency_key', 'like', '%:interno')->sole();
    expect($interno->titulo)->toBe("Se le reclamaron facturas a {$this->compania->razon_social}")
        ->and($interno->cuerpo)->toBe('Falta la factura de 1 vehículo.')
        ->and(DB::table('avisos_destinatarios')->where('aviso_id', $interno->id)->pluck('user_id')->all())->toBe([$elegida->id]);
});

it('el listado exportado trae lo que pide el libro de compras: dominio, certificado de baja y el detalle del vehículo', function (): void {
    $planilla = new class implements App\Shared\Planillas\Planilla
    {
        /** @var list<string> */
        public array $encabezados = [];

        /** @var list<list<string|int|float|null>> */
        public array $filas = [];

        public function escribir(string $destino, array $encabezados, iterable $filas): void
        {
            $this->encabezados = $encabezados;
            foreach ($filas as $fila) {
                $this->filas[] = $fila;
            }
        }
    };
    app()->instance(App\Shared\Planillas\Planilla::class, $planilla);
    $formulario = new App\Modules\Casos\Application\Data\FormularioData(App\Modules\Casos\Domain\Enums\ParteFormulario::Vehiculo, 'FORM-E2E-1', 'CTRL-E2E-1', 'CB-E2E-0001', null, null);
    app(App\Modules\Casos\Application\Actions\RegisterCasoAction::class)->execute(fichaDePrueba(compania: $this->compania, formularios: [$formulario]), actorDePrueba());

    $this->get('/api/v1/casos/exportar')->assertOk()->streamedContent();

    $fila = array_combine($planilla->encabezados, $planilla->filas[0]);
    expect($fila['RP'])->toBe(RP_DE_PRUEBA)
        ->and($fila['Dominio'])->toBe('ZZ999ZZ')
        ->and($fila['Certificado de baja'])->toBe('CB-E2E-0001')
        ->and($fila['Vehículo'])->not->toBe('')
        ->and($fila['Compañía'])->toBe($this->compania->razon_social);
});

it('el listado exportado es el de trabajo: el anulado sale solo si se lo pide por su estado', function (): void {
    $planilla = new class implements App\Shared\Planillas\Planilla
    {
        /** @var list<list<string|int|float|null>> */
        public array $filas = [];

        public function escribir(string $destino, array $encabezados, iterable $filas): void
        {
            $this->filas = [];
            foreach ($filas as $fila) {
                $this->filas[] = $fila;
            }
        }
    };
    app()->instance(App\Shared\Planillas\Planilla::class, $planilla);
    $enCurso = casoDePrueba(compania: $this->compania);
    $anulado = casoDePrueba(dominio: 'ZZ888ZZ', compania: $this->compania);
    DB::table('casos')->where('id', $anulado->id)->update(['estado' => 'anulado', 'anulado_at' => now(), 'anulado_motivo' => 'Se cayó']);
    $rps = function (string $filtro) use ($planilla): array {
        $this->get("/api/v1/casos/exportar?{$filtro}")->assertOk()->streamedContent();

        return array_column($planilla->filas, 0);
    };

    expect($rps('sin_factura=1'))->toBe([$enCurso->rp])
        ->and($rps('estado[]=anulado'))->toBe([$anulado->rp]);
});
