<?php

declare(strict_types=1);

use App\Shared\Etiquetas\CatalogoEtiquetas;
use App\Shared\Etiquetas\EstadoConEtiqueta;
use App\Shared\Etiquetas\EtiquetaEstado;
use App\Shared\Etiquetas\EtiquetasEstado;
use App\Shared\Etiquetas\SincronizarEtiquetas;

enum SemaforoDePrueba: string implements EstadoConEtiqueta
{
    case Rojo = 'rojo';
    case Azul = 'azul';

    public static function maquina(): string
    {
        return 'prueba.semaforo';
    }

    public static function circuito(): string
    {
        return 'Circuito de prueba';
    }

    public function etiquetaInicial(): string
    {
        return $this === self::Rojo ? 'Esperando documentación' : 'Dado de baja';
    }

    public function colorInicial(): ?string
    {
        return $this->value;
    }
}

beforeEach(function (): void {
    sembrarBase();
    app(CatalogoEtiquetas::class)->registrar(SemaforoDePrueba::class);
    app(SincronizarEtiquetas::class)->execute();
});

it('cada estado sale con su valor estable y la palabra que ve el cliente', function (): void {
    expect(app(EtiquetasEstado::class)->de(SemaforoDePrueba::Rojo))
        ->toBe(['valor' => 'rojo', 'etiqueta' => 'Esperando documentación', 'color' => 'rojo']);
});

it('el cliente cambia la palabra sin tocar el estado interno', function (): void {
    actingAsWithPermissions(['parametros.editar']);
    $id = EtiquetaEstado::query()->where(['maquina' => 'prueba.semaforo', 'valor' => 'rojo'])->value('id');

    $this->putJson("/api/v1/etiquetas-estado/{$id}", ['etiqueta' => 'Falta el papel', 'color' => 'rojo'])->assertOk();
    app(SincronizarEtiquetas::class)->execute();

    expect(app(EtiquetasEstado::class)->de(SemaforoDePrueba::Rojo)['etiqueta'])->toBe('Falta el papel');
});

it('cada palabra dice a qué circuito y a qué estado corresponde, sin códigos internos', function (): void {
    actingAsWithPermissions(['parametros.editar']);

    $filas = $this->getJson('/api/v1/etiquetas-estado')->assertOk()->json('data');

    expect($filas)->not->toBeEmpty()
        ->and(collect($filas)->pluck('maquina')->unique()->count())->toBeGreaterThan(1);
    foreach ($filas as $fila) {
        expect($fila['circuito'])->toBeString()->not->toBe('')->not->toContain('_')->not->toContain('.')
            ->and($fila['estado'])->toBeString()->not->toBe('')->not->toContain('_');
    }
});

it('el estado original se sigue viendo aunque el cliente cambie la palabra, también al guardarla', function (): void {
    actingAsWithPermissions(['parametros.editar']);
    $id = EtiquetaEstado::query()->where(['maquina' => 'prueba.semaforo', 'valor' => 'rojo'])->value('id');

    $this->putJson("/api/v1/etiquetas-estado/{$id}", ['etiqueta' => 'Falta el papel', 'color' => 'rojo'])->assertOk()
        ->assertJsonPath('data.etiqueta', 'Falta el papel')
        ->assertJsonPath('data.circuito', 'Circuito de prueba')
        ->assertJsonPath('data.estado', 'Esperando documentación');

    $fila = collect($this->getJson('/api/v1/etiquetas-estado')->json('data'))->firstWhere('id', $id);
    expect($fila)->toMatchArray(['etiqueta' => 'Falta el papel', 'circuito' => 'Circuito de prueba', 'estado' => 'Esperando documentación']);
});

it('cada estado registrado declara su circuito: lo exige el contrato', function (): void {
    expect((new ReflectionClass(EstadoConEtiqueta::class))->hasMethod('circuito'))->toBeTrue();

    foreach (app(CatalogoEtiquetas::class)->todos() as $enum) {
        expect($enum::circuito())->not->toBe('');
    }
});
