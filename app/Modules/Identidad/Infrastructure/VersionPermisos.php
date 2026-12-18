<?php

declare(strict_types=1);

namespace App\Modules\Identidad\Infrastructure;

use Illuminate\Contracts\Cache\Repository as Cache;

/**
 * Versión global de la matriz (ADR-004 §9): cualquier cambio la incrementa e invalida la cache de todos
 * de una vez. Con ~41 personas, recalcular es trivial y no hay riesgo de olvidar una clave.
 */
final class VersionPermisos
{
    private const string CLAVE = 'permisos:version';

    public function __construct(private readonly Cache $cache) {}

    public function actual(): int
    {
        return (int) $this->cache->rememberForever(self::CLAVE, static fn (): int => 1);
    }

    public function incrementar(): void
    {
        $this->cache->forever(self::CLAVE, $this->actual() + 1);
    }
}
