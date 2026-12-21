<?php

declare(strict_types=1);

namespace App\Shared\Exceptions;

use App\Shared\Http\Responses\ApiResponse;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Throwable;

/**
 * Renderiza toda excepción con el formato { data, message, errors }.
 * Solo renderiza: el reporte al log lo sigue haciendo el handler de Laravel.
 * Laravel ya convirtió ModelNotFound → 404 y AuthorizationException → 403 antes de llegar acá.
 */
final class ApiExceptionRenderer
{
    /**
     * Estados cuyo mensaje original no se muestra: puede filtrar nombres internos
     * (modelos, rutas) o no le sirve al usuario.
     */
    private const array GENERIC_MESSAGES = [
        Response::HTTP_NOT_FOUND => 'Recurso no encontrado.',
        Response::HTTP_METHOD_NOT_ALLOWED => 'Método no permitido.',
        419 => 'La sesión expiró. Volvé a cargar la página.',
        Response::HTTP_TOO_MANY_REQUESTS => 'Demasiados intentos. Esperá un momento.',
        Response::HTTP_SERVICE_UNAVAILABLE => 'Servicio no disponible.',
    ];

    private const string SERVER_ERROR_MESSAGE = 'Error interno del servidor.';

    public function __invoke(Throwable $exception, Request $request): ?JsonResponse
    {
        return match (true) {
            // Trae su propia respuesta armada: la devuelve Laravel tal cual.
            $exception instanceof HttpResponseException => null,
            $exception instanceof ValidationException => ApiResponse::error(
                $exception->getMessage(),
                $exception->status,
                $exception->errors(),
            ),
            $exception instanceof ReglaDeNegocioException => ApiResponse::error(
                $exception->detalle(),
                Response::HTTP_UNPROCESSABLE_ENTITY,
                ['regla' => $exception->regla, 'detalle' => $exception->detalle()],
            ),
            $exception instanceof ConflictoDeVersionException => ApiResponse::error(
                $exception->getMessage(),
                Response::HTTP_CONFLICT,
                ['conflicto' => 'version', 'version' => $exception->versionVigente],
            ),
            $exception instanceof RequiereConfirmacion => ApiResponse::error(
                $exception->getMessage(),
                Response::HTTP_CONFLICT,
                ['confirmacion' => ['tipo' => $exception->tipo, 'detalle' => $exception->getMessage()]],
            ),
            $exception instanceof AuthenticationException => ApiResponse::error(
                'No autenticado.',
                Response::HTTP_UNAUTHORIZED,
            ),
            $exception instanceof HttpExceptionInterface => $this->renderHttpException($exception),
            default => $this->renderServerError($exception),
        };
    }

    private function renderHttpException(HttpExceptionInterface $exception): JsonResponse
    {
        $status = $exception->getStatusCode();
        $message = self::GENERIC_MESSAGES[$status] ?? $exception->getMessage();

        if ($message === '') {
            $message = Response::$statusTexts[$status] ?? self::SERVER_ERROR_MESSAGE;
        }

        /** @var array<string, string> $headers */
        $headers = $exception->getHeaders();

        return ApiResponse::error($message, $status, headers: $headers);
    }

    private function renderServerError(Throwable $exception): JsonResponse
    {
        $exposeDetails = config('app.debug') === true && app()->environment('local', 'testing');

        if (! $exposeDetails) {
            return ApiResponse::error(self::SERVER_ERROR_MESSAGE, Response::HTTP_INTERNAL_SERVER_ERROR);
        }

        return ApiResponse::error(self::SERVER_ERROR_MESSAGE, Response::HTTP_INTERNAL_SERVER_ERROR, extra: [
            'debug' => [
                'exception' => $exception::class,
                'message' => $exception->getMessage(),
                'file' => $exception->getFile(),
                'line' => $exception->getLine(),
            ],
        ]);
    }
}
