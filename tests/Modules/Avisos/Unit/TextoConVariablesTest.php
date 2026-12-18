<?php

declare(strict_types=1);

use App\Modules\Avisos\Domain\Enums\Canal;
use App\Modules\Avisos\Domain\Rules\TextoConVariables;

it('arma el texto reemplazando las variables por sus valores', function (): void {
    expect(TextoConVariables::armar('Vehículo RP {rp} ({dominio}) retirado.', ['rp' => 1234, 'dominio' => 'ZZ001ZZ']))
        ->toBe('Vehículo RP 1234 (ZZ001ZZ) retirado.');
});

it('deja a la vista la variable que no tiene valor', function (): void {
    expect(TextoConVariables::armar('RP {rp}, siniestro {siniestro}', ['rp' => 7]))->toBe('RP 7, siniestro {siniestro}');
});

it('los avisos solo salen por el sistema o por correo, nunca por WhatsApp', function (): void {
    expect(array_map(fn (Canal $c): string => $c->value, Canal::cases()))->toBe(['sistema', 'email']);
});
