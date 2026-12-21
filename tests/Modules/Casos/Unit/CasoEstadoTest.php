<?php

declare(strict_types=1);

use App\Modules\Casos\Domain\Enums\CasoEstado;

it('la tabla completa de transiciones del caso: solo las previstas se permiten', function (): void {
    $permitidas = [
        'por_identificar>activo', 'por_identificar>anulado',
        'activo>historico', 'activo>anulado',
    ];

    foreach (CasoEstado::cases() as $desde) {
        foreach (CasoEstado::cases() as $hacia) {
            $par = "{$desde->value}>{$hacia->value}";
            expect($desde->puedePasarA($hacia))->toBe(in_array($par, $permitidas, true), $par);
        }
    }
});
