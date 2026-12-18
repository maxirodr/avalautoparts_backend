<?php

declare(strict_types=1);

use App\Shared\Parametros\CatalogoParametros;
use App\Shared\Parametros\ParametroDelModulo;
use App\Shared\Permisos\CatalogoPermisos;
use App\Shared\Permisos\PermisoDelModulo;

/*
| Un provider de módulo que redefine register() sin llamar a parent::register() deja sus permisos y
| parámetros fuera del catálogo sin ningún error. Cada enum declarado en Contracts tiene que estar registrado.
*/

/** @return list<array{string, class-string}> */
function enumsDeclaradosPorLosModulos(string $sufijo): array
{
    $enums = [];
    foreach (glob(app_path('Modules/*/Contracts/*'.$sufijo.'.php')) ?: [] as $archivo) {
        $modulo = basename(dirname($archivo, 2));
        $enum = 'App\\Modules\\'.$modulo.'\\Contracts\\'.basename($archivo, '.php');
        if ($enum === 'App\\Modules\\'.$modulo.'\\Contracts\\'.$modulo.$sufijo) {
            $enums[] = [$modulo, $enum];
        }
    }

    return $enums;
}

it('registra en el catálogo los permisos que declara cada módulo', function (): void {
    $catalogo = app(CatalogoPermisos::class);

    foreach (enumsDeclaradosPorLosModulos('Permiso') as [$modulo, $enum]) {
        expect(is_subclass_of($enum, PermisoDelModulo::class))->toBeTrue();
        foreach ($enum::cases() as $caso) {
            expect($catalogo->existe($caso->value))->toBeTrue("{$modulo}: falta {$caso->value} en el catálogo de permisos");
        }
    }
});

it('registra en el catálogo los parámetros que declara cada módulo', function (): void {
    $catalogo = app(CatalogoParametros::class);

    foreach (enumsDeclaradosPorLosModulos('Parametro') as [$modulo, $enum]) {
        expect(is_subclass_of($enum, ParametroDelModulo::class))->toBeTrue();
        foreach ($enum::cases() as $caso) {
            expect($catalogo->get($caso->value))->not->toBeNull("{$modulo}: falta {$caso->value} en el catálogo de parámetros");
        }
    }
});
