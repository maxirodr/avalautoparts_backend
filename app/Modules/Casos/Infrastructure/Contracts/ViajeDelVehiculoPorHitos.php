<?php

declare(strict_types=1);

namespace App\Modules\Casos\Infrastructure\Contracts;

use App\Modules\Casos\Contracts\ViajeDelVehiculo;
use App\Modules\Casos\Domain\Enums\TipoHito;
use App\Modules\Casos\Domain\Models\HitoCaso;
use Carbon\CarbonImmutable;

final readonly class ViajeDelVehiculoPorHitos implements ViajeDelVehiculo
{
    public function salio(int $casoId): ?CarbonImmutable
    {
        return $this->primero($casoId, TipoHito::Traslado);
    }

    public function llego(int $casoId): ?CarbonImmutable
    {
        return $this->primero($casoId, TipoHito::Llegada);
    }

    private function primero(int $casoId, TipoHito $tipo): ?CarbonImmutable
    {
        return HitoCaso::query()->where('caso_id', $casoId)->where('tipo', $tipo)->orderBy('ocurrido_at')->first()?->ocurrido_at?->toImmutable();
    }
}
