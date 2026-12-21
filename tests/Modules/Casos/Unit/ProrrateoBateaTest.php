<?php

declare(strict_types=1);

use App\Modules\Casos\Domain\Rules\ProrrateoBatea;

it('reparte en partes iguales sin perder ni agregar centavos', function (int $total, int $unidades, array $partes): void {
    expect(ProrrateoBatea::entre($total, $unidades))->toBe($partes)
        ->and(array_sum(ProrrateoBatea::entre($total, $unidades)))->toBe($total);
})->with([
    'exacto' => [90000, 3, [30000, 30000, 30000]],
    'sobra un centavo' => [100000, 3, [33334, 33333, 33333]],
    'sobran dos' => [11, 3, [5, 3, 3]],
    'una unidad' => [101, 1, [101]],
    'sin costo' => [0, 2, [0, 0]],
]);

it('sin unidades o con costo negativo no se reparte', function (int $total, int $unidades): void {
    ProrrateoBatea::entre($total, $unidades);
})->with([[100, 0], [-1, 2]])->throws(InvalidArgumentException::class);
