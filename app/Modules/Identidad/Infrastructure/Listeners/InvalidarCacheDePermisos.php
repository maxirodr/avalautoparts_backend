<?php

declare(strict_types=1);

namespace App\Modules\Identidad\Infrastructure\Listeners;

use App\Modules\Identidad\Events\PermisosCambiados;
use App\Modules\Identidad\Infrastructure\VersionPermisos;

final readonly class InvalidarCacheDePermisos
{
    public function __construct(private VersionPermisos $version) {}

    public function handle(PermisosCambiados $evento): void
    {
        $this->version->incrementar();
    }
}
