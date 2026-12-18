<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\Traits;

use App\Shared\Http\Responses\ApiResponse;
use App\Shared\Logging\RequestLogContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Para el caso excepcional en que un controller atrapa un error a propósito (p. ej. un servicio externo):
 * lo deja en el canal "errors" con contexto completo y responde sin filtrar el mensaje interno.
 * No reemplaza al handler global: no se usa para envolver código con un catch genérico.
 */
trait SafeErrorResponse
{
    protected function safeError(Throwable $exception, string $fallback = 'Error interno del servidor.', int $status = 500): JsonResponse
    {
        Log::channel('errors')->error($fallback, [
            ...RequestLogContext::forException(request(), $exception),
            'exception' => $exception->getMessage(),
        ]);

        return ApiResponse::error(config('app.debug') === true ? $exception->getMessage() : $fallback, $status);
    }
}
