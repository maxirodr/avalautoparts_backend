<?php

declare(strict_types=1);

namespace App\Shared\Http\Responses;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Symfony\Component\HttpFoundation\Response;

/**
 * Única forma de responder de la API: { data, message, errors } (+ meta en listados paginados).
 */
final class ApiResponse
{
    /** Los mensajes van en español: sin escapar tildes (\u00e9). */
    private const int JSON_OPTIONS = JSON_UNESCAPED_UNICODE;

    public static function success(mixed $data = null, ?string $message = null, int $status = Response::HTTP_OK): JsonResponse
    {
        if ($data instanceof JsonResource) {
            $data = $data->resolve(request());
        }

        return new JsonResponse([
            'data' => $data,
            'message' => $message,
            'errors' => null,
        ], $status, [], self::JSON_OPTIONS);
    }

    public static function created(mixed $data = null, ?string $message = null): JsonResponse
    {
        return self::success($data, $message, Response::HTTP_CREATED);
    }

    /**
     * @param  LengthAwarePaginator<array-key, mixed>  $paginator
     * @param  class-string<JsonResource>|null  $resource
     */
    public static function paginated(LengthAwarePaginator $paginator, ?string $resource = null, ?string $message = null): JsonResponse
    {
        $items = $resource === null
            ? $paginator->items()
            : $resource::collection($paginator->items())->resolve(request());

        return new JsonResponse([
            'data' => $items,
            'message' => $message,
            'errors' => null,
            'meta' => [
                'current_page' => $paginator->currentPage(),
                'per_page' => $paginator->perPage(),
                'total' => $paginator->total(),
                'last_page' => $paginator->lastPage(),
            ],
        ], Response::HTTP_OK, [], self::JSON_OPTIONS);
    }

    /**
     * @param  array<string, mixed>|null  $errors  por campo (422 de forma) o un código estable (regla, acceso, conflicto)
     * @param  array<string, mixed>  $extra
     * @param  array<string, string>  $headers
     */
    public static function error(string $message, int $status, ?array $errors = null, array $extra = [], array $headers = []): JsonResponse
    {
        return new JsonResponse([
            'data' => null,
            'message' => $message,
            'errors' => $errors,
            ...$extra,
        ], $status, $headers, self::JSON_OPTIONS);
    }

    /**
     * Tamaño de página pedido por el cliente (?per_page=), acotado a lo configurado.
     */
    public static function perPage(Request $request): int
    {
        $default = (int) config('api.pagination.default_per_page');
        $max = (int) config('api.pagination.max_per_page');

        return max(1, min($request->integer('per_page', $default), $max));
    }
}
