<?php

declare(strict_types=1);

namespace App\Modules\Stock\Http\Controllers;

use App\Modules\Stock\Application\Queries\FichaDePiezaQuery;
use App\Modules\Stock\Domain\Models\Pieza;
use App\Shared\Http\Responses\ApiResponse;
use Illuminate\Http\JsonResponse;

final readonly class PiezasController
{
    public function mostrar(Pieza $pieza, FichaDePiezaQuery $ficha): JsonResponse
    {
        return ApiResponse::success($ficha->de($pieza));
    }
}
