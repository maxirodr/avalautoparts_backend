<?php

declare(strict_types=1);

use App\Modules\Avisos\Contracts\RegistroMensajesPreseteados;
use App\Modules\Avisos\Domain\Models\PlantillaAviso;

beforeEach(function (): void {
    sembrarBase();
    $this->withHeaders(['Origin' => ORIGEN_SPA, 'Referer' => ORIGEN_SPA.'/']);
});

it('cada mensaje del tracking migrado queda como el texto de un aviso al tramitador', function (): void {
    $id = app(RegistroMensajesPreseteados::class)->registrarMensajePreseteado('Vehículo retirado', 'El vehículo fue retirado.');

    $plantilla = PlantillaAviso::query()->findOrFail($id);
    expect($plantilla->tipo_aviso)->toBe('vehiculo_retirado')
        ->and($plantilla->nombre)->toBe('Vehículo retirado')
        ->and($plantilla->asunto)->toBe('Vehículo retirado')
        ->and($plantilla->cuerpo)->toBe('El vehículo fue retirado.')
        ->and($plantilla->canal->value)->toBe('email')
        ->and($plantilla->activo)->toBeTrue();
});

it('volver a migrar un mensaje no pisa lo que editó el administrador', function (): void {
    $registro = app(RegistroMensajesPreseteados::class);
    $id = $registro->registrarMensajePreseteado('Vehículo retirado', 'Texto original.');
    PlantillaAviso::query()->whereKey($id)->update(['cuerpo' => 'Texto corregido por el administrador.']);

    expect($registro->registrarMensajePreseteado('Vehículo retirado', 'Texto original.'))->toBe($id)
        ->and(PlantillaAviso::query()->paraTramitadores()->count())->toBe(1)
        ->and(PlantillaAviso::query()->findOrFail($id)->cuerpo)->toBe('Texto corregido por el administrador.');
});

it('el administrador edita el texto de un aviso con el permiso de las palabras de los estados', function (): void {
    $id = app(RegistroMensajesPreseteados::class)->registrarMensajePreseteado('Vehículo retirado', 'Texto original.');
    $uuid = PlantillaAviso::query()->findOrFail($id)->uuid;
    actingAsWithPermissions(['parametros.editar']);

    $this->getJson('/api/v1/avisos/plantillas')->assertOk()->assertJsonFragment(['uuid' => $uuid]);
    $this->putJson("/api/v1/avisos/plantillas/{$uuid}", ['asunto' => 'RP {rp}: vehículo retirado', 'cuerpo' => 'Retiramos el vehículo {dominio}.', 'activo' => false])
        ->assertOk()
        ->assertJsonPath('data.asunto', 'RP {rp}: vehículo retirado')
        ->assertJsonPath('data.activo', false);
});

it('sin permiso no se editan los textos de los avisos', function (): void {
    $id = app(RegistroMensajesPreseteados::class)->registrarMensajePreseteado('Vehículo retirado', 'Texto original.');
    actingAsWithPermissions(['casos.companias']);

    $this->putJson('/api/v1/avisos/plantillas/'.PlantillaAviso::query()->findOrFail($id)->uuid, ['asunto' => 'X', 'cuerpo' => 'Y', 'activo' => true])
        ->assertForbidden();
});

it('un texto vacío no se guarda', function (): void {
    $id = app(RegistroMensajesPreseteados::class)->registrarMensajePreseteado('Vehículo retirado', 'Texto original.');
    actingAsWithPermissions(['parametros.editar']);

    $this->putJson('/api/v1/avisos/plantillas/'.PlantillaAviso::query()->findOrFail($id)->uuid, ['asunto' => 'Asunto', 'cuerpo' => '', 'activo' => true])
        ->assertUnprocessable()
        ->assertJsonPath('errors.cuerpo.0', 'Escribí el texto del aviso.');
});
