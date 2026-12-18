<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Shared\Logging\ErrorLogReader;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

/**
 * GET /api/errors — infra /bug-report. Protegido por ERRORS_TOKEN (Bearer o ?token=).
 * 10 intentos fallidos desde una IP en una hora → baneo de 24 h.
 * El formato de respuesta lo fija la spec de bug-reporting-autofixing, no el sobre {data,message,errors}.
 */
final class ErrorLogController extends Controller
{
    private const MAX_ATTEMPTS = 10;

    public function __construct(private readonly ErrorLogReader $reader) {}

    public function index(Request $request): JsonResponse
    {
        $ip = (string) $request->ip();

        if (Cache::has("errors_banned:{$ip}")) {
            return response()->json(['error' => 'Banned'], 403);
        }

        $attemptsKey = "errors_attempts:{$ip}";
        $attempts = (int) Cache::get($attemptsKey, 0);
        if ($attempts >= self::MAX_ATTEMPTS) {
            Cache::put("errors_banned:{$ip}", true, now()->addDay());
            Log::warning('errors_log.banned', ['ip' => $ip]);

            return response()->json(['error' => 'Banned'], 403);
        }
        Cache::put($attemptsKey, $attempts + 1, now()->addHour());

        if (! $this->tokenIsValid($request)) {
            Log::warning('errors_log.unauthorized', ['ip' => $ip]);

            return response()->json(['error' => 'Unauthorized'], 401);
        }
        Cache::forget($attemptsKey);

        return $this->respond($request->string('date', now()->toDateString())->toString(), $request->query('search'));
    }

    private function tokenIsValid(Request $request): bool
    {
        $expected = config('app.errors_token');
        $given = $request->bearerToken() ?? $request->query('token');

        return is_string($expected) && $expected !== '' && is_string($given) && hash_equals($expected, $given);
    }

    private function respond(string $date, mixed $search): JsonResponse
    {
        $search = is_string($search) ? $search : null;

        if ($date === 'all') {
            $dates = $this->reader->availableDates();
            if ($dates === []) {
                return response()->json(['error' => 'No error logs available', 'available_dates' => []], 404);
            }
            $entries = $this->reader->entries($dates, $search);

            return response()->json(['date' => 'all', 'total' => count($entries), 'errors' => $entries, 'dates_included' => $dates]);
        }

        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) !== 1 || ! $this->reader->existsFor($date)) {
            return response()->json([
                'error' => "No logs for date {$date}",
                'available_dates' => $this->reader->availableDates(),
            ], 404);
        }

        $entries = $this->reader->entries([$date], $search);

        return response()->json(['date' => $date, 'total' => count($entries), 'errors' => $entries]);
    }
}
