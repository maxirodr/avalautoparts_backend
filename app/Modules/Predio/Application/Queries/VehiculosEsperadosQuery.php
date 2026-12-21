<?php

declare(strict_types=1);

namespace App\Modules\Predio\Application\Queries;

use App\Modules\Casos\Contracts\CasoLookup;
use App\Modules\Casos\Contracts\CasoResumen;
use App\Modules\Predio\Domain\Enums\SituacionVehiculo;
use App\Modules\Predio\Domain\Models\UbicacionVehiculo;

/**
 * Los vehículos que todavía no llegaron, los últimos dados de alta primero. El celular los guarda mientras hay señal
 * para poder recibirlos sin ella (§4, ADR-006 §2). El que no entra en la lista se busca con señal, como siempre.
 */
final readonly class VehiculosEsperadosQuery
{
    private const int MAXIMO = 100;

    public function __construct(private CasoLookup $casos) {}

    /** @return list<CasoResumen> */
    public function todos(): array
    {
        // El que viaja de un predio a otro también se espera; el que se fue del todo, no.
        $enViaje = UbicacionVehiculo::query()->vigentes()->where('situacion', SituacionVehiculo::EnTransito)->select('caso_id');
        $yaLlegaron = UbicacionVehiculo::query()->whereNotIn('caso_id', $enViaje)->distinct()->pluck('caso_id')->map(fn (mixed $id): int => (int) $id)->all();

        return $this->casos->activosSalvo(array_values($yaLlegaron), self::MAXIMO);
    }
}
