<?php

declare(strict_types=1);

namespace App\Providers;

use App\Shared\Archivos\AutorizadoresDeArchivos;
use App\Shared\Archivos\Fotos\ProcesadorFotos;
use App\Shared\Archivos\Fotos\ProcesadorFotosImagick;
use App\Shared\Mail\CuidarCasillasReales;
use App\Shared\Modules\ModuleDiscovery;
use App\Shared\Planillas\Planilla;
use App\Shared\Planillas\PlanillaXlsx;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Middleware\TrustProxies;
use Illuminate\Http\Request;
use Illuminate\Mail\Events\MessageSending;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;

final class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(AutorizadoresDeArchivos::class);
        $this->app->bind(ProcesadorFotos::class, ProcesadorFotosImagick::class);
        $this->app->bind(Planilla::class, PlanillaXlsx::class);

        foreach (ModuleDiscovery::providers(app_path('Modules')) as $provider) {
            $this->app->register($provider);
        }
    }

    public function boot(): void
    {
        $this->configureTransport();
        $this->configureRateLimiters();
        Event::listen(MessageSending::class, CuidarCasillasReales::class);
    }

    private function configureTransport(): void
    {
        /** @var string|null $trustedProxies */
        $trustedProxies = config('security.trusted_proxies');
        if ($trustedProxies !== null && $trustedProxies !== '') {
            TrustProxies::at($trustedProxies === '*' ? '*' : explode(',', $trustedProxies));
        }

        URL::forceHttps(config('security.force_https') === true);
    }

    private function configureRateLimiters(): void
    {
        RateLimiter::for('api', function (Request $request): Limit {
            $key = $request->user()?->getAuthIdentifier() ?? $request->ip();

            return Limit::perMinute((int) config('api.rate_limit_per_minute'))->by((string) $key);
        });

        // Resend admite pocos envíos por segundo: la cola de mail sale a ritmo fijo.
        RateLimiter::for('mail', fn (): Limit => Limit::perSecond((int) config('mail.queue.per_second')));
    }
}
