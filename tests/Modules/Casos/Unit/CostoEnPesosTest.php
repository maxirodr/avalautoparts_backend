<?php

declare(strict_types=1);

use App\Modules\Casos\Domain\Rules\CostoEnPesos;
use App\Modules\Casos\Domain\ValueObjects\ValorDelDolar;

it('pasa el costo a pesos con el valor medio, redondeado al centavo', function (int $usd, string $promedio, int $pesos): void {
    expect(CostoEnPesos::de($usd, $promedio))->toBe($pesos);
})->with([
    [100000, '1625.0000', 162500000],
    [1, '1624.5000', 1625],
    [333, '1000.1250', 333042],
    [0, '1625.0000', 0],
]);

it('una cotización en cero no es una cotización', function (): void {
    new ValorDelDolar('0', '1650');
})->throws(InvalidArgumentException::class);
