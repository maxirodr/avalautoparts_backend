<?php

declare(strict_types=1);

namespace App\Modules\Casos\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/** Emitir un traslado, sumarle un tramo o corregirlo (§6.1). */
final class TramoRequest extends FormRequest
{
    use LeeViaje;

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $viaje = $this->reglasDelViaje();
        $viaje['transporte'] = ['required_if:grua_propia,false,0', ...$viaje['transporte']];

        return match ($this->route()?->getName()) {
            'casos.traslados.store' => [
                ...$viaje,
                'origen' => $this->reglaDeUbicacion(),
                'destino' => [...$this->reglaDeUbicacion(), 'different:origen'],
                'primera_parada' => ['nullable', ...array_slice($this->reglaDeUbicacion(), 1)],
            ],
            'casos.traslados.tramos.store' => [...$viaje, 'destino' => $this->reglaDeUbicacion()],
            default => $viaje,
        };
    }
}
