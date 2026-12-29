<?php

declare(strict_types=1);

namespace Tests\Modules\Tramites\Support;

use App\Modules\Tramites\Contracts\AptitudDelCaso;
use App\Modules\Tramites\Contracts\TramiteDeCaso;

/** Doble de TramiteDeCaso: todos aptos, salvo los que se marquen con su motivo. */
final class TramiteDeCasoFalso implements TramiteDeCaso
{
    /** @var array<int, string> */
    private array $noAptos = [];

    public static function instalar(): self
    {
        $falso = new self;
        app()->instance(TramiteDeCaso::class, $falso);

        return $falso;
    }

    public function noApto(int $casoId, string $motivo): void
    {
        $this->noAptos[$casoId] = $motivo;
    }

    public function aptitud(int $casoId): AptitudDelCaso
    {
        return isset($this->noAptos[$casoId]) ? AptitudDelCaso::noApto($this->noAptos[$casoId]) : AptitudDelCaso::apto();
    }

    public function aptitudes(array $casos): array
    {
        $aptitudes = [];
        foreach ($casos as $caso) {
            $aptitudes[$caso->id] = $this->aptitud($caso->id);
        }

        return $aptitudes;
    }

    public function pasos(array $casoIds): array
    {
        return [];
    }
}
