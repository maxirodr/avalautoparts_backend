<?php

declare(strict_types=1);

use App\Http\Controllers\Api\ErrorLogController;
use App\Http\Controllers\Api\HealthController;
use App\Shared\Exceptions\ApiExceptionRenderer;
use App\Shared\Exceptions\ErrorLogReporter;
use App\Shared\Http\Controllers\RootStatusController;
use App\Shared\Http\Middleware\RedirectToHttps;
use App\Shared\Http\Middleware\SecurityHeaders;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        apiPrefix: 'api/v1',
        then: function (): void {
            Route::get('/', RootStatusController::class)->name('root');
            // Infra /bug-report (contrato fijo: /api/health y /api/errors, fuera de /api/v1 y sin sesión).
            Route::get('/api/health', [HealthController::class, 'index'])->name('health');
            Route::get('/api/errors', [ErrorLogController::class, 'index'])->name('errors');
        },
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // SecurityHeaders va primero (el más externo): así cubre también las respuestas que cortan antes,
        // como el preflight de CORS, el modo mantenimiento o la redirección a HTTPS.
        $middleware->prepend(RedirectToHttps::class);
        $middleware->prepend(SecurityHeaders::class);
        $middleware->statefulApi();
        $middleware->throttleApi('api');
        // El borrador es un formulario a medio cargar: vuelve tal como se guardó. Un '' que vuelve null
        // no tiene la forma del formulario, y la pantalla lo descartaría.
        $esBorrador = fn (Request $request): bool => $request->is('api/v1/borradores/*');
        $middleware->convertEmptyStringsToNull(except: [$esBorrador]);
        $middleware->trimStrings(except: [$esBorrador]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(fn (Request $request): bool => true);
        $exceptions->report(new ErrorLogReporter);
        $exceptions->render(new ApiExceptionRenderer);
    })->create();
