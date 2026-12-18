<?php

declare(strict_types=1);

use App\Modules\Stock\Contracts\StockPermiso;
use App\Shared\Http\Resources\CamposConPermiso;
use App\Shared\Http\Responses\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Route;

beforeEach(function (): void {
    sembrarBase();

    $resource = new class(['nombre' => 'Óptica delantera de prueba', 'precio' => 1234500]) extends JsonResource
    {
        public function toArray(Request $request): array
        {
            return [
                'nombre' => $this->resource['nombre'],
                'precio' => CamposConPermiso::siPuede($request, StockPermiso::VerPrecios, fn () => $this->resource['precio']),
            ];
        }
    };

    Route::middleware(['api', 'auth:sanctum', 'permiso:stock.consultar'])
        ->get('/api/v1/_test/pieza', fn () => ApiResponse::success($resource));
});

it('ver precios es un permiso: sin él la clave precio no viaja en la respuesta', function (): void {
    actingAsWithPermissions(['stock.consultar']);

    $data = $this->getJson('/api/v1/_test/pieza')->assertOk()->json('data');

    expect($data)->toBe(['nombre' => 'Óptica delantera de prueba'])->not->toHaveKey('precio');
});

it('con el permiso de ver precios, el precio sale', function (): void {
    actingAsRolInicial('Vendedor');

    $this->getJson('/api/v1/_test/pieza')->assertOk()->assertJsonPath('data.precio', 1234500);
});
