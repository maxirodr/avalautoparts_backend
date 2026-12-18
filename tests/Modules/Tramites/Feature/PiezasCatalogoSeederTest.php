<?php

declare(strict_types=1);

use App\Modules\Tramites\Database\Seeders\PiezasCatalogoSeeder;
use App\Modules\Tramites\Domain\Enums\ClasePiezaCatalogo;
use App\Modules\Tramites\Domain\Models\PiezaCatalogo;
use App\Modules\Tramites\Domain\Models\PiezaCatalogoAlias;

it('carga el catálogo oficial completo con su clase, asterisco y condición de entrega', function (): void {
    $this->seed(PiezasCatalogoSeeder::class);

    $capot = PiezaCatalogo::query()->where('codigo_oficial', '0080')->sole();
    $alforjas = PiezaCatalogo::query()->where('codigo_oficial', '0320')->sole();

    expect(PiezaCatalogo::query()->count())->toBe(188)
        ->and(PiezaCatalogo::query()->where('requiere_ingeniero', true)->count())->toBe(51)
        ->and(PiezaCatalogo::query()->where('codigo_oficial', 'not regexp', '^[0-9]{4}$')->count())->toBe(0)
        ->and($capot->condicion_entrega)->toBe('SIN LA TRABA')
        ->and($capot->clase)->toBe(ClasePiezaCatalogo::Apc)
        ->and($alforjas->clase)->toBe(ClasePiezaCatalogo::C)
        ->and([$alforjas->aplica_auto, $alforjas->aplica_camioneta, $alforjas->aplica_camion])->toBe([false, false, true])
        ->and(PiezaCatalogo::query()->where('codigo_oficial', '0200')->sole()->tiene_numero_grabado)->toBeTrue()
        ->and(PiezaCatalogoAlias::query()->count())->toBe(5);
});

it('se puede correr en cada deploy: no duplica y no toca qué piezas pide Aval', function (): void {
    $this->seed(PiezasCatalogoSeeder::class);
    PiezaCatalogo::query()->where('codigo_oficial', '0010')->update(['activo' => true]);

    $this->seed(PiezasCatalogoSeeder::class);

    expect(PiezaCatalogo::query()->count())->toBe(188)
        ->and(PiezaCatalogoAlias::query()->count())->toBe(5)
        ->and(PiezaCatalogo::query()->where('activo', true)->pluck('codigo_oficial')->all())->toBe(['0010']);
});
