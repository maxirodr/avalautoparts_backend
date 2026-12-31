<?php

declare(strict_types=1);

use App\Modules\Casos\Domain\Models\Caso;
use App\Modules\Predio\Domain\Models\UbicacionVehiculo;
use App\Modules\Stock\Application\Actions\ProyectarPiezaEnMostrador;
use App\Modules\Stock\Contracts\DesarmeDePiezas;
use App\Modules\Stock\Domain\Enums\ConfirmacionPieza;
use App\Modules\Stock\Domain\Enums\SituacionPieza;
use App\Modules\Stock\Domain\Enums\TipoEstructura;
use App\Modules\Stock\Domain\Models\EstructuraVehiculo;
use App\Modules\Stock\Domain\Models\MostradorPieza;
use App\Modules\Stock\Domain\Models\PiezaHistorial;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\Modules\Stock\Support\Deposito;
use Tests\Modules\Stock\Support\Partidos;
use Tests\Modules\Stock\Support\Piezas;

beforeEach(function (): void {
    sembrarBase();
    $this->withHeaders(['Origin' => ORIGEN_SPA, 'Referer' => ORIGEN_SPA.'/']);
    $this->sector = sectorDePrueba(letra: 'C', numero: 3, tope: 4);
    $this->partir = fn (Caso $caso, array $cabina = []) => $this->postJson("/api/v1/stock/vehiculos/{$caso->uuid}/particion", ['piezas_de_cabina' => $cabina]);
    $this->ubicar = fn (EstructuraVehiculo $parte, array $lugar) => $this->postJson("/api/v1/stock/estructuras/{$parte->uuid}/ubicacion", $lugar);
});

it('parte una camioneta en chasis y cabina con el mismo RP: no nace otro vehículo ni otro número', function (): void {
    $caso = Partidos::vehiculo(1, 'camioneta', $this->sector);
    [$techo, $zocalo, $larguero] = [Piezas::nueva(casoId: 1, rp: 900001), Piezas::nueva(casoId: 1, rp: 900001), Piezas::nueva(casoId: 1, rp: 900001)];
    $suelta = Piezas::nueva(casoId: 1, rp: 900001, confirmacion: ConfirmacionPieza::Confirmada);
    app(DesarmeDePiezas::class)->desarmada($suelta->uuid, (string) Str::uuid7(), null);
    $casosAntes = Caso::query()->count();
    $deposito = actingAsRolInicial('Depósito y logística');

    ($this->partir)($caso, [$techo->uuid, $zocalo->uuid])->assertOk()
        ->assertJsonPath('data.partido', true)->assertJsonPath('data.lleva_cabina', true)
        ->assertJsonPath('data.estructuras.0.tipo', 'chasis')->assertJsonPath('data.estructuras.0.rp', 900001)
        ->assertJsonPath('data.estructuras.1.tipo', 'cabina')->assertJsonPath('data.estructuras.1.rp', 900001)
        ->assertJsonPath('data.estructuras.1.piezas_puestas', 2)
        ->assertJsonCount(1, 'data.grupos.sueltas')->assertJsonCount(1, 'data.grupos.chasis')->assertJsonCount(2, 'data.grupos.cabina')
        ->assertJsonPath('data.grupos.chasis.0.uuid', $larguero->uuid)->assertJsonPath('data.grupos.chasis.0.donde', 'En el chasis')
        ->assertJsonPath('data.grupos.sueltas.0.uuid', $suelta->uuid);

    $partes = EstructuraVehiculo::query()->get();
    expect(Caso::query()->count())->toBe($casosAntes)
        ->and($partes)->toHaveCount(2)
        ->and($partes->pluck('caso_id')->unique()->all())->toBe([1])
        ->and($partes->pluck('partido_por')->unique()->all())->toBe([$deposito->id])
        ->and($techo->refresh()->rp)->toBe(900001)
        ->and($techo->estructura_id)->toBe(Partidos::parte(1, TipoEstructura::Cabina)->id)
        ->and($larguero->refresh()->estructura_id)->toBe(Partidos::parte(1, TipoEstructura::Chasis)->id)
        ->and($suelta->refresh()->estructura_id)->toBeNull()
        ->and(PiezaHistorial::query()->where(['pieza_id' => $techo->id, 'maquina' => 'grupo', 'hacia' => 'cabina', 'created_by' => $deposito->id])->exists())->toBeTrue();
});

it('al partir, la ubicación del vehículo entero se cierra y cada parte arranca en el mismo lugar con la suya', function (): void {
    $caso = Partidos::vehiculo(2, 'camion', $this->sector);
    actingAsRolInicial('Depósito y logística');

    ($this->partir)($caso)->assertOk()
        ->assertJsonPath('data.estructuras.0.ubicacion', 'La Loma · C-3')->assertJsonPath('data.estructuras.1.ubicacion', 'La Loma · C-3')
        ->assertJsonPath('data.vehiculo.ubicacion', null);

    $filas = UbicacionVehiculo::query()->where('caso_id', 2)->orderBy('id')->get();
    expect($filas)->toHaveCount(3)
        ->and($filas[0]->retirado_at)->not->toBeNull()
        ->and($filas[0]->motivo_retiro?->value)->toBe('particion')
        ->and($filas->whereNull('retirado_at')->pluck('parte')->all())->toBe(['chasis', 'cabina'])
        ->and($filas->whereNull('retirado_at')->pluck('sector_id')->unique()->all())->toBe([$this->sector->id]);
});

it('en un auto no hay cabina: queda solo el chasis, con las piezas que le quedan puestas', function (): void {
    $caso = Partidos::vehiculo(3, 'auto', $this->sector);
    $zocalo = Piezas::nueva(casoId: 3, rp: 900003);
    actingAsRolInicial('Depósito y logística');

    ($this->partir)($caso, [$zocalo->uuid])->assertUnprocessable()->assertJsonPath('errors.regla', 'cabina_no_aplica');
    expect(EstructuraVehiculo::query()->count())->toBe(0);

    ($this->partir)($caso)->assertOk()->assertJsonPath('data.lleva_cabina', false)
        ->assertJsonCount(1, 'data.estructuras')->assertJsonPath('data.grupos.cabina', null)
        ->assertJsonPath('data.grupos.chasis.0.uuid', $zocalo->uuid);
    $this->putJson("/api/v1/stock/piezas/{$zocalo->uuid}/grupo", ['grupo' => 'cabina'])
        ->assertUnprocessable()->assertJsonPath('errors.regla', 'cabina_no_aplica');
});

it('la base no deja crear una cabina en un auto ni dos chasis del mismo vehículo', function (): void {
    Partidos::vehiculo(4, 'auto', $this->sector);
    Partidos::partir(4);
    $fila = fn (string $tipo): array => ['uuid' => (string) Str::uuid7(), 'caso_id' => 4, 'tipo_vehiculo' => 'auto', 'tipo' => $tipo, 'estado' => 'guardada', 'partido_at' => now(), 'created_at' => now(), 'updated_at' => now()];

    expect(fn () => DB::table('estructuras_vehiculo')->insert($fila('cabina')))->toThrow(QueryException::class)
        ->and(fn () => DB::table('estructuras_vehiculo')->insert($fila('chasis')))->toThrow(QueryException::class)
        ->and(fn () => DB::table('estructuras_vehiculo')->insert(['tipo_vehiculo' => 'camioneta'] + $fila('cabina')))->toThrow(QueryException::class);
});

it('una pieza no puede quedar puesta en el chasis de otro vehículo', function (): void {
    Partidos::vehiculo(5, 'auto', $this->sector);
    Partidos::partir(5);
    $ajena = Piezas::nueva(casoId: 6, rp: 900006);

    expect(fn () => DB::table('piezas')->where('id', $ajena->id)->update(['estructura_id' => Partidos::parte(5, TipoEstructura::Chasis)->id]))
        ->toThrow(QueryException::class);
});

it('partir dos veces el mismo vehículo no duplica partes ni ubicaciones', function (): void {
    $caso = Partidos::vehiculo(7, 'camioneta', $this->sector);
    $pieza = Piezas::nueva(casoId: 7, rp: 900007);
    actingAsRolInicial('Depósito y logística');

    ($this->partir)($caso, [$pieza->uuid])->assertOk();
    ($this->partir)($caso)->assertOk()->assertJsonCount(2, 'data.estructuras')->assertJsonCount(1, 'data.grupos.cabina');

    expect(EstructuraVehiculo::query()->where('caso_id', 7)->count())->toBe(2)
        ->and(UbicacionVehiculo::query()->where('caso_id', 7)->whereNull('retirado_at')->count())->toBe(2)
        ->and(PiezaHistorial::query()->where(['pieza_id' => $pieza->id, 'maquina' => 'grupo'])->count())->toBe(1);
});

it('no parte un vehículo que todavía no está en el predio, ni uno que no se desarma, ni con una pieza que no está puesta en él', function (): void {
    $sinRecibir = casoConId(8);
    casoConId(9, complicado: true);
    $complicado = Partidos::vehiculo(9, 'camioneta', $this->sector);
    $caso = Partidos::vehiculo(10, 'camioneta', $this->sector);
    $deOtro = Piezas::nueva(casoId: 11, rp: 900011);
    actingAsRolInicial('Depósito y logística');

    ($this->partir)($sinRecibir)->assertUnprocessable()->assertJsonPath('errors.regla', 'vehiculo_sin_recibir');
    ($this->partir)($complicado)->assertUnprocessable()->assertJsonPath('errors.regla', 'vehiculo_no_se_desarma');
    ($this->partir)($caso, [$deOtro->uuid])->assertUnprocessable()->assertJsonPath('errors.regla', 'pieza_no_esta_puesta');
    expect(EstructuraVehiculo::query()->count())->toBe(0);
});

it('cada parte tiene su propia ubicación: la cabina en un sector del predio y el chasis en un lugar del depósito', function (): void {
    $caso = Partidos::vehiculo(12, 'camioneta', $this->sector);
    Partidos::partir(12);
    $otroSector = sectorDePrueba(letra: 'D', numero: 1, tope: 1);
    $lugar = Partidos::lugarDelDeposito('Ruta', 'Lugar 2', capacidad: 1);
    $estante = Deposito::en('Ruta', 'D-7');
    [$chasis, $cabina] = [Partidos::parte(12, TipoEstructura::Chasis), Partidos::parte(12, TipoEstructura::Cabina)];
    $deposito = actingAsRolInicial('Depósito y logística');

    ($this->ubicar)($cabina, ['sector' => $otroSector->uuid])->assertOk()->assertJsonPath('data.ubicacion', 'La Loma · D-1')->assertJsonPath('data.en_deposito', false);
    ($this->ubicar)($chasis, ['estanteria' => $estante->uuid])->assertUnprocessable()->assertJsonPath('errors.regla', 'no_es_lugar_para_estructuras');
    ($this->ubicar)($chasis, ['sector' => $otroSector->uuid])->assertUnprocessable()->assertJsonPath('errors.regla', 'sector_lleno');
    ($this->ubicar)($chasis, ['estanteria' => $lugar->uuid])->assertOk()->assertJsonPath('data.ubicacion', 'Ruta · Lugar 2')->assertJsonPath('data.en_deposito', true);

    $this->getJson("/api/v1/stock/vehiculos/{$caso->uuid}/piezas")->assertOk()
        ->assertJsonPath('data.estructuras.0.ubicacion', 'Ruta · Lugar 2')->assertJsonPath('data.estructuras.1.ubicacion', 'La Loma · D-1');
    $this->getJson('/api/v1/stock/estructuras?ubicacion='.ubicacion('Ruta')->uuid)->assertOk()
        ->assertJsonCount(1, 'data')->assertJsonPath('data.0.tipo', 'chasis')->assertJsonPath('data.0.rp', 900012);
    $this->getJson('/api/v1/stock/estructuras')->assertOk()->assertJsonCount(2, 'data');
    $this->getJson('/api/v1/stock/depositos')->assertOk()->assertJsonPath('data.0.estanterias.1.nombre', 'Lugar 2')
        ->assertJsonPath('data.0.estanterias.1.ocupadas', 1)->assertJsonPath('data.0.estanterias.1.libres', 0);

    $vigente = UbicacionVehiculo::query()->where('estructura_id', $chasis->id)->whereNull('retirado_at')->sole();
    expect($vigente->situacion->value)->toBe('en_deposito_autopartes')->and($vigente->created_by)->toBe($deposito->id)
        ->and(UbicacionVehiculo::query()->where('sector_id', $this->sector->id)->whereNull('retirado_at')->count())->toBe(0);
});

it('ubicar una parte desde el celular resiste el reenvío: el mismo pedido no la ubica dos veces', function (): void {
    Partidos::vehiculo(13, 'auto', $this->sector);
    Partidos::partir(13);
    $chasis = Partidos::parte(13, TipoEstructura::Chasis);
    $lugar = Partidos::lugarDelDeposito();
    actingAsRolInicial('Depósito y logística');
    $pedido = ['estanteria' => $lugar->uuid, 'uuid' => (string) Str::uuid7()];

    ($this->ubicar)($chasis, $pedido)->assertOk();
    ($this->ubicar)($chasis, $pedido)->assertOk();
    ($this->ubicar)($chasis, ['estanteria' => $lugar->uuid])->assertOk();
    ($this->ubicar)($chasis, [])->assertUnprocessable()->assertJsonValidationErrors('sector');
    ($this->ubicar)($chasis, ['sector' => $this->sector->uuid, 'estanteria' => $lugar->uuid])->assertUnprocessable()->assertJsonValidationErrors('sector');

    expect(UbicacionVehiculo::query()->where('estructura_id', $chasis->id)->count())->toBe(2);
});

it('lo que queda puesto en el chasis se mueve con él: el mostrador lo muestra donde está el chasis sin tocar la pieza', function (): void {
    Partidos::vehiculo(14, 'camioneta', $this->sector);
    $zocalo = Piezas::nueva(casoId: 14, rp: 900014);
    $techo = Piezas::nueva(casoId: 14, rp: 900014);
    Partidos::partir(14, [$techo->uuid]);
    app(ProyectarPiezaEnMostrador::class)->vehiculo(14);
    $antes = DB::table('piezas')->where('id', $zocalo->id)->value('updated_at');

    expect(MostradorPieza::query()->find($zocalo->id))->grupo->toBe('chasis')->donde->toBe('estructura')
        ->etiqueta_ubicacion->toBe('Chasis · La Loma · C-3')->sector_id->toBe($this->sector->id)
        ->and(MostradorPieza::query()->find($techo->id))->grupo->toBe('cabina')->etiqueta_ubicacion->toBe('Cabina · La Loma · C-3');

    actingAsRolInicial('Depósito y logística');
    ($this->ubicar)(Partidos::parte(14, TipoEstructura::Chasis), ['estanteria' => Partidos::lugarDelDeposito('Ruta', 'Lugar 3')->uuid])->assertOk();

    expect(MostradorPieza::query()->find($zocalo->id))->etiqueta_ubicacion->toBe('Chasis · Ruta · Lugar 3')
        ->ubicacion_id->toBe(ubicacion('Ruta')->id)->sector_id->toBeNull()->estructura_id->toBe(Partidos::parte(14, TipoEstructura::Chasis)->id)
        ->and(MostradorPieza::query()->find($techo->id)?->etiqueta_ubicacion)->toBe('Cabina · La Loma · C-3')
        ->and(DB::table('piezas')->where('id', $zocalo->id)->value('updated_at'))->toBe($antes)
        ->and(app(ProyectarPiezaEnMostrador::class)->vehiculo(14))->toBe(0);
});

it('el mostrador y la ficha contestan por las piezas de un vehículo partido, con su grupo y dónde está su parte', function (): void {
    Partidos::vehiculo(15, 'camioneta', $this->sector);
    $techo = Piezas::nueva(casoId: 15, rp: 900015);
    Partidos::partir(15, [$techo->uuid]);
    app(ProyectarPiezaEnMostrador::class)->vehiculo(15);
    actingAsRolInicial('Vendedor');

    $this->getJson('/api/v1/stock/mostrador?rp=900015')->assertOk()->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.grupo', 'cabina')->assertJsonPath('data.0.donde', 'estructura')
        ->assertJsonPath('data.0.ubicacion', 'Cabina · La Loma · C-3')->assertJsonPath('data.0.situacion', 'puesta');
    $this->getJson("/api/v1/stock/piezas/{$techo->uuid}")->assertOk()
        ->assertJsonPath('data.grupo', 'cabina')->assertJsonPath('data.ubicacion', 'Cabina · La Loma · C-3')->assertJsonPath('data.rp', 900015);
});

it('la pieza que se saca de la cabina pasa a suelta y sale de donde está la cabina, no de donde está el chasis', function (): void {
    Partidos::vehiculo(16, 'camioneta', $this->sector);
    $techo = Piezas::nueva(casoId: 16, rp: 900016, confirmacion: ConfirmacionPieza::Confirmada);
    Partidos::partir(16, [$techo->uuid]);
    actingAsRolInicial('Depósito y logística');
    ($this->ubicar)(Partidos::parte(16, TipoEstructura::Chasis), ['estanteria' => Partidos::lugarDelDeposito('Ruta')->uuid])->assertOk();

    app(DesarmeDePiezas::class)->desarmada($techo->uuid, (string) Str::uuid7(), null);

    expect($techo->refresh())->situacion->toBe(SituacionPieza::Desarmada)->estructura_id->toBeNull()->ubicacion_id->toBe(ubicacion('La Loma')->id)
        ->and(MostradorPieza::query()->find($techo->id)?->grupo)->toBe('suelta');
    $this->putJson("/api/v1/stock/piezas/{$techo->uuid}/grupo", ['grupo' => 'chasis'])->assertUnprocessable()->assertJsonPath('errors.regla', 'pieza_no_esta_puesta');
});

it('corrige en qué parte está puesta una pieza y lo deja en su historia', function (): void {
    Partidos::vehiculo(17, 'camioneta', $this->sector);
    $pieza = Piezas::nueva(casoId: 17, rp: 900017);
    $sinPartir = Piezas::nueva(casoId: 18, rp: 900018);
    Partidos::partir(17);
    $deposito = actingAsRolInicial('Depósito y logística');
    $pasar = fn ($p, string $grupo) => $this->putJson("/api/v1/stock/piezas/{$p->uuid}/grupo", ['grupo' => $grupo]);

    $pasar($pieza, 'cabina')->assertOk()->assertJsonPath('data.grupo', 'cabina');
    $pasar($pieza, 'cabina')->assertOk();
    $pasar($pieza, 'techo')->assertUnprocessable()->assertJsonValidationErrors('grupo');
    $pasar($sinPartir, 'chasis')->assertUnprocessable()->assertJsonPath('errors.regla', 'vehiculo_sin_partir');

    expect($pieza->refresh()->estructura_id)->toBe(Partidos::parte(17, TipoEstructura::Cabina)->id)
        ->and(PiezaHistorial::query()->where(['pieza_id' => $pieza->id, 'maquina' => 'grupo', 'desde' => 'chasis', 'hacia' => 'cabina', 'created_by' => $deposito->id])->count())->toBe(1);
});

it('las piezas de un vehículo sin partir se ven todas en el primer grupo, con dónde está el vehículo', function (): void {
    $caso = Partidos::vehiculo(19, 'auto', $this->sector);
    Piezas::nueva(casoId: 19, rp: 900019);
    Piezas::nueva(casoId: 19, rp: 900019, confirmacion: ConfirmacionPieza::Descartada);
    actingAsRolInicial('Vendedor');

    $this->getJson("/api/v1/stock/vehiculos/{$caso->uuid}/piezas")->assertOk()
        ->assertJsonPath('data.partido', false)->assertJsonPath('data.vehiculo.ubicacion', 'La Loma · C-3')->assertJsonPath('data.vehiculo.rp', 900019)
        ->assertJsonCount(1, 'data.grupos.sueltas')->assertJsonCount(0, 'data.grupos.chasis')->assertJsonPath('data.grupos.sueltas.0.donde', 'En el vehículo');
});

it('partir y ubicar es del depósito: el vendedor mira los tres grupos y no cambia nada, y sin permiso no se ve', function (): void {
    $caso = Partidos::vehiculo(20, 'camioneta', $this->sector);
    $pieza = Piezas::nueva(casoId: 20, rp: 900020);
    Partidos::partir(20);
    $chasis = Partidos::parte(20, TipoEstructura::Chasis);
    $otro = Partidos::vehiculo(21, 'auto', $this->sector);

    actingAsWithPermissions(['stock.consultar']);
    $this->getJson("/api/v1/stock/vehiculos/{$caso->uuid}/piezas")->assertOk();
    $this->getJson('/api/v1/stock/estructuras')->assertForbidden();
    ($this->partir)($otro)->assertForbidden();
    ($this->ubicar)($chasis, ['sector' => $this->sector->uuid])->assertForbidden();
    $this->putJson("/api/v1/stock/piezas/{$pieza->uuid}/grupo", ['grupo' => 'cabina'])->assertForbidden();

    actingAsWithPermissions(['stock.consultar_todo']);
    $this->getJson('/api/v1/stock/estructuras')->assertOk()->assertJsonCount(2, 'data');
    ($this->partir)($otro)->assertForbidden();

    actingAsWithPermissions(['predio.recibir']);
    $this->getJson("/api/v1/stock/vehiculos/{$caso->uuid}/piezas")->assertForbidden();

    actingAsWithPermissions(['stock.deposito']);
    $this->getJson('/api/v1/stock/vehiculos/'.Str::uuid7().'/piezas')->assertNotFound();
    $this->postJson('/api/v1/stock/vehiculos/'.Str::uuid7().'/particion')->assertNotFound();
    $this->postJson('/api/v1/stock/estructuras/'.Str::uuid7().'/ubicacion', ['sector' => $this->sector->uuid])->assertNotFound();
    expect(EstructuraVehiculo::query()->where('caso_id', 21)->exists())->toBeFalse();
});

it('la parte que ya se compactó o se vendió como corte no se ubica', function (): void {
    Partidos::vehiculo(22, 'auto', $this->sector);
    Partidos::partir(22);
    $chasis = Partidos::parte(22, TipoEstructura::Chasis);
    $chasis->forceFill(['estado' => 'compactada'])->save();
    actingAsRolInicial('Depósito y logística');

    ($this->ubicar)($chasis, ['sector' => $this->sector->uuid])->assertUnprocessable()->assertJsonPath('errors.regla', 'estructura_ya_no_esta');
    $this->getJson('/api/v1/stock/estructuras')->assertOk()->assertJsonCount(0, 'data');
});

it('a un vehículo partido no se le cambia el tipo: la ficha lo rechaza con la regla en palabras y el resto se sigue corrigiendo', function (): void {
    $caso = Partidos::vehiculo(20, 'camioneta', $this->sector);
    Partidos::partir(20);
    actingAsRolInicial('Administración');
    $ficha = fn (string $tipo, int $anio): array => ['tipo_caso' => 'baja_04d', 'vehiculo' => ['dominio' => 'ZZ 920 ZZ', 'anio' => $anio, 'tipo_vehiculo' => $tipo]];

    $this->putJson("/api/v1/casos/{$caso->uuid}", $ficha('auto', 2016))->assertUnprocessable()
        ->assertJsonPath('errors.regla', 'vehiculo_partido')
        ->assertJsonPath('message', 'Ese vehículo ya está partido en chasis y cabina: no se le puede cambiar el tipo. La cabina solo existe en camionetas y camiones.');
    expect(DB::table('vehiculos')->where('caso_id', $caso->id)->value('tipo_vehiculo'))->toBe('camioneta');

    $this->putJson("/api/v1/casos/{$caso->uuid}", $ficha('camioneta', 2016))->assertOk();
    expect((int) $caso->vehiculo()->value('anio'))->toBe(2016);
});

it('al vehículo sin partir se le corrige el tipo como siempre', function (): void {
    $caso = Partidos::vehiculo(21, 'auto', $this->sector);
    actingAsRolInicial('Administración');

    $this->putJson("/api/v1/casos/{$caso->uuid}", ['tipo_caso' => 'baja_04d', 'vehiculo' => ['dominio' => 'ZZ 921 ZZ', 'anio' => 2015, 'tipo_vehiculo' => 'camioneta']])->assertOk();

    expect(DB::table('vehiculos')->where('caso_id', $caso->id)->value('tipo_vehiculo'))->toBe('camioneta');
});
