<?php

declare(strict_types=1);

namespace App\Modules\Casos\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/** Armar una batea o corregir su camión, su costo y los números del remito y del COT (§6.1). */
final class BateaRequest extends FormRequest
{
    use LeeViaje;

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $viaje = $this->reglasDelViaje();
        $viaje['transporte'] = ['required', ...array_slice($viaje['transporte'], 1)];

        return $this->isMethod('POST') ? [
            ...$viaje,
            'casos' => ['required', 'array', 'min:1', 'max:50'],
            'casos.*' => ['required', 'uuid', 'distinct', 'exists:casos,uuid'],
            'origen' => $this->reglaDeUbicacion(),
            'destino' => [...$this->reglaDeUbicacion(), 'different:origen'],
        ] : [
            ...$viaje,
            'remito_talonario' => ['nullable', 'string', 'max:30'],
            'cot' => ['nullable', 'string', 'max:40'],
        ];
    }

    /** @return non-empty-list<string> */
    public function casos(): array
    {
        /** @var non-empty-list<string> */
        return array_values((array) $this->validated('casos'));
    }
}
