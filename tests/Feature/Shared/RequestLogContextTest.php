<?php

declare(strict_types=1);

use App\Shared\Logging\RequestLogContext;
use Illuminate\Http\Request;

it('lo que se busca por la URL no queda en los logs', function (): void {
    $contexto = RequestLogContext::forRequest(Request::create('/api/v1/predio/vehiculos?buscar=ZZ999ZZ&token=abc&page=2'));

    expect($contexto['url'])->toContain('page=2')->not->toContain('ZZ999ZZ')->not->toContain('abc')
        ->and(json_encode($contexto))->not->toContain('ZZ999ZZ');
});
