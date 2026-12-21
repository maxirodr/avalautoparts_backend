<?php

declare(strict_types=1);

namespace App\Modules\Tramites\Providers;

use App\Modules\Casos\Events\CasoRegistrado;
use App\Modules\Tramites\Contracts\CatalogoPiezas;
use App\Modules\Tramites\Contracts\ObleasDePiezas;
use App\Modules\Tramites\Contracts\TramiteDeCaso;
use App\Modules\Tramites\Domain\Enums\SemaforoTramite;
use App\Modules\Tramites\Domain\Enums\TramiteEstado;
use App\Modules\Tramites\Domain\Planillas\Parsers\ParserPlanilla04d;
use App\Modules\Tramites\Domain\Planillas\Parsers\ParserPlanillaIpv;
use App\Modules\Tramites\Domain\Planillas\Pdf\LectorPdf;
use App\Modules\Tramites\Domain\Planillas\SelectorParserPlanilla;
use App\Modules\Tramites\Infrastructure\Catalogo\EloquentCatalogoPiezas;
use App\Modules\Tramites\Infrastructure\Contracts\ObleasDePiezasPorEloquent;
use App\Modules\Tramites\Infrastructure\Contracts\TramiteDeCasoPorEloquent;
use App\Modules\Tramites\Infrastructure\Listeners\AbrirTramiteDelCaso;
use App\Modules\Tramites\Infrastructure\Pdf\PopplerLectorPdf;
use App\Shared\Modules\ModuleServiceProvider;
use Illuminate\Support\Facades\Event;

final class TramitesServiceProvider extends ModuleServiceProvider
{
    /** Parsers de la planilla del ente (ADR-009 §2): un formato nuevo del ente = un parser más acá. */
    public const string TAG_PARSERS_PLANILLA = 'tramites.parsers_planilla';

    public function register(): void
    {
        parent::register();

        $this->app->bind(CatalogoPiezas::class, EloquentCatalogoPiezas::class);
        $this->app->bind(TramiteDeCaso::class, TramiteDeCasoPorEloquent::class);
        $this->app->bind(ObleasDePiezas::class, ObleasDePiezasPorEloquent::class);

        $this->app->bind(LectorPdf::class, static fn (): PopplerLectorPdf => new PopplerLectorPdf(
            directorioBinarios: (string) config('tramites.planilla_ente.poppler_bin_dir'),
            timeoutSegundos: (int) config('tramites.planilla_ente.timeout_segundos'),
            maximoBytes: (int) config('tramites.planilla_ente.maximo_bytes'),
            maximoPaginas: (int) config('tramites.planilla_ente.maximo_paginas'),
        ));

        $this->app->tag([ParserPlanilla04d::class, ParserPlanillaIpv::class], self::TAG_PARSERS_PLANILLA);

        $this->app->bind(SelectorParserPlanilla::class, fn (): SelectorParserPlanilla => new SelectorParserPlanilla(
            $this->app->tagged(self::TAG_PARSERS_PLANILLA),
        ));
    }

    public function boot(): void
    {
        parent::boot();

        Event::listen(CasoRegistrado::class, AbrirTramiteDelCaso::class);
    }

    protected function estados(): array
    {
        return [TramiteEstado::class, SemaforoTramite::class];
    }
}
