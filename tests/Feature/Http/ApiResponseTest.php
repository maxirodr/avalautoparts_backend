<?php

declare(strict_types=1);

use App\Shared\Http\Responses\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;

it('envuelve la respuesta exitosa en { data, message, errors }', function (): void {
    $response = ApiResponse::success(['id' => 7], 'Listo.');

    expect($response->getStatusCode())->toBe(200)
        ->and($response->getData(true))->toBe(['data' => ['id' => 7], 'message' => 'Listo.', 'errors' => null]);
});

it('responde 201 al crear', function (): void {
    expect(ApiResponse::created(['id' => 1])->getStatusCode())->toBe(201);
});

it('pagina con meta y el mismo formato', function (): void {
    $paginator = new LengthAwarePaginator([['id' => 1], ['id' => 2]], total: 5, perPage: 2, currentPage: 1);

    expect(ApiResponse::paginated($paginator)->getData(true))->toBe([
        'data' => [['id' => 1], ['id' => 2]],
        'message' => null,
        'errors' => null,
        'meta' => ['current_page' => 1, 'per_page' => 2, 'total' => 5, 'last_page' => 3],
    ]);
});

it('usa el tamaño de página por defecto de la configuración y acota el máximo', function (): void {
    config(['api.pagination.default_per_page' => 25, 'api.pagination.max_per_page' => 100]);

    expect(ApiResponse::perPage(Request::create('/')))->toBe(25)
        ->and(ApiResponse::perPage(Request::create('/', parameters: ['per_page' => 500])))->toBe(100)
        ->and(ApiResponse::perPage(Request::create('/', parameters: ['per_page' => 0])))->toBe(1);
});
