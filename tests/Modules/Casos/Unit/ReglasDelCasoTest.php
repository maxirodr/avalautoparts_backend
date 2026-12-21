<?php

declare(strict_types=1);

use App\Modules\Casos\Domain\Enums\ParteFormulario;
use App\Modules\Casos\Domain\Enums\TipoCaso;
use App\Modules\Casos\Domain\Enums\TipoFormulario;
use App\Modules\Casos\Domain\ValueObjects\Dominio;

it('el dominio se guarda sin espacios, guiones ni minúsculas', function (?string $cargado, ?string $guardado): void {
    expect(Dominio::normalizar($cargado))->toBe($guardado);
})->with([
    ['zz 999 zz', 'ZZ999ZZ'],
    ['ZZ-999-ZZ', 'ZZ999ZZ'],
    [' zzz999 ', 'ZZZ999'],
    ['', null],
    [null, null],
]);

it('el 04CAM lleva dos formularios 04, uno del chasis y otro del motor', function (): void {
    expect(TipoCaso::Baja04cam->partesDeFormulario())->toBe([ParteFormulario::Chasis, ParteFormulario::Motor])
        ->and(TipoCaso::Baja04cam->tipoFormulario())->toBe(TipoFormulario::F04)
        ->and(TipoCaso::Baja04d->partesDeFormulario())->toBe([ParteFormulario::Vehiculo])
        ->and(TipoCaso::Formulario08->partesDeFormulario())->toBe([]);
});
