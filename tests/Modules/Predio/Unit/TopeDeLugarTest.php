<?php

declare(strict_types=1);

use App\Modules\Predio\Domain\Rules\TopeDeLugar;

it('verifica el tope del sector y además el de la zona', function (?int $topeSector, int $enSector, bool $provisorio, int $topeZona, int $enZona, ?string $esperado): void {
    expect(TopeDeLugar::excedido($topeSector, $enSector, $provisorio, $topeZona, $enZona))->toBe($esperado);
})->with([
    'entra' => [3, 2, false, 10, 9, null],
    'sector lleno' => [3, 3, false, 10, 3, 'sector_lleno'],
    'zona llena con lugar en el sector' => [3, 1, false, 5, 5, 'zona_llena'],
    'tope bajado por debajo de lo ocupado' => [1, 3, false, 10, 3, 'sector_lleno'],
    'provisoria sin tope, aunque la zona esté llena' => [null, 40, true, 5, 5, null],
    'provisoria con tope propio' => [2, 2, true, 5, 0, 'sector_lleno'],
]);

it('los lugares libres nunca son negativos y sin tope no se informan', function (): void {
    expect(TopeDeLugar::libres(3, 5))->toBe(0)
        ->and(TopeDeLugar::libres(5, 2))->toBe(3)
        ->and(TopeDeLugar::libres(null, 2))->toBeNull();
});
