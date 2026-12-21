<?php

declare(strict_types=1);

namespace App\Modules\Identidad\Http\Controllers;

use App\Modules\Identidad\Application\Queries\InicioQuery;
use App\Shared\Auth\Actor;
use App\Shared\Http\Responses\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final readonly class InicioController
{
    public function __invoke(Request $request, InicioQuery $inicio): JsonResponse
    {
        return ApiResponse::success($inicio->de(Actor::desde($request)));
    }
}
