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
